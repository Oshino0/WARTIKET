<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\EoPayout;
use App\Models\Payment;
use App\Models\Withdrawal;
use App\Services\EoReport;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use OwnsRecords;

    public function index(Request $request, WithdrawalService $withdrawals)
    {
        $eoId = $this->eoId();
        $from = $request->query('from');
        $to = $request->query('to');
        $source = in_array($request->query('source'), ['online', 'ots', 'upgrade'], true) ? $request->query('source') : null;

        $payments = Payment::with([
            'order',
            'withdrawals' => fn ($q) => $q->where('eo_id', $eoId)->latest('withdrawals.id'),
        ])
            ->whereHas('order', fn ($o) => $o->ownedBy($eoId)->when($source, fn ($q) => $q->where('source', $source)))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = EoReport::summary($eoId, $from, $to, $source);
        $allTime = EoReport::summary($eoId);
        $paidOut = EoReport::paidOut($eoId);
        $outstanding = max(0, round($allTime['net'] - $paidOut, 2));

        return view('eo.payments.index', [
            'payments' => $payments,
            'summary' => $summary,
            'paidOut' => $paidOut,
            'outstanding' => $outstanding,
            'payouts' => EoPayout::where('eo_id', $eoId)->latest('paid_at')->latest('id')->limit(15)->get(),
            'withdrawals' => Withdrawal::where('eo_id', $eoId)->latest('id')->limit(15)->get(),
            'withdrawalQuote' => $withdrawals->quote($eoId),
        ]);
    }
}
