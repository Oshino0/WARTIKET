<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\Ticket;
use App\Services\OtsService;
use App\Services\ScanService;
use App\Services\UpgradeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UpgradeController extends Controller
{
    use OwnsRecords;

    public function index(Request $request, UpgradeService $upgrades, ScanService $scanner)
    {
        $code = trim((string) $request->query('code', ''));
        $tickets = $code === '' ? collect() : $upgrades->lookup($code, $this->eoId(), $scanner);

        return view('eo.upgrade.index', [
            'code' => $code,
            'tickets' => $tickets,
            'paidValues' => $tickets->mapWithKeys(fn ($t) => [$t->id => $upgrades->paidValue($t)]),
            'blockers' => $tickets->mapWithKeys(fn ($t) => [$t->id => $upgrades->blocker($t)]),
        ]);
    }

    public function show(Ticket $ticket, UpgradeService $upgrades)
    {
        $ticket = $this->owned($ticket);
        $blocker = $upgrades->blocker($ticket);

        return view('eo.upgrade.show', [
            'ticket' => $ticket,
            'blocker' => $blocker,
            'paid' => $upgrades->paidValue($ticket),
            'targets' => $blocker ? collect() : $upgrades->targets($ticket),
            'methods' => OtsService::METHODS,
        ]);
    }

    public function store(Request $request, Ticket $ticket, UpgradeService $upgrades, OtsService $ots)
    {
        $ticket = $this->owned($ticket);
        $data = $request->validate([
            'target_type_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(array_keys(OtsService::METHODS))],
            'cash_received' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ], ['target_type_id.required' => 'Pilih tiket tujuan.']);

        $result = $upgrades->upgrade(
            $request->user(), $ticket->id, (int) $data['target_type_id'], $data['payment_method'],
            isset($data['cash_received']) ? (float) $data['cash_received'] : null, $ots,
            isset($data['quantity']) ? (int) $data['quantity'] : null,
        );

        $notice = match ($result['email']) {
            'sent' => ' E-tiket baru dikirim ke email.',
            'failed' => ' Email gagal terkirim; cetak struk atau kirim ulang dari halaman ini.',
            default => '',
        };

        return redirect()->route('eo.ots.receipt', $result['order'])->with('status', ($result['old']->status === 'upgraded' ? 'Upgrade berhasil. Tiket lama dinonaktifkan.' : 'Upgrade berhasil. Tiket lama sekarang untuk '.$result['old']->quantity.' orang.').$notice);
    }

    private function owned(Ticket $ticket): Ticket
    {
        $ticket->load(['orderItem.order', 'orderItem.ticketType.product', 'checkins']);
        $this->authorizeOwner($ticket->orderItem?->order?->eo_id);

        return $ticket;
    }
}
