<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketCheckin;
use App\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    use OwnsRecords;

    private const MANIFEST_PAGE = 1500;

    /** EO id for this operator, or null when platform admin may see every ticket. */
    private function scanScope(): ?int
    {
        $user = auth()->user();
        if ($user?->isAdmin() || $user?->isOfficer()) {
            return null;
        }

        return $this->eoId();
    }

    public function index()
    {
        $eoId = $this->scanScope();
        $today = now()->toDateString();

        $countQuery = TicketCheckin::whereDate('checkin_date', $today)
            ->whereHas('ticket.orderItem.order', function ($o) use ($eoId) {
                if ($eoId !== null) {
                    $o->where('eo_id', $eoId);
                }
            });

        return view('eo.scan.index', [
            'todayCount' => (int) $countQuery->join('tickets', 'tickets.id', '=', 'ticket_checkins.ticket_id')->sum('tickets.quantity'),
        ]);
    }

    public function check(Request $request, ScanService $scanner): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:100']]);

        return response()->json($scanner->check($request->user(), $data['code'], $request->userAgent()));
    }

    /**
     * Today's admissible tickets for offline validation, paged by ticket id.
     * Only tickets that would pass the online checks right now are included.
     * Platform admin gets every EO; EO staff only their own.
     */
    public function manifest(Request $request): JsonResponse
    {
        $eoId = $this->scanScope();
        $today = now()->toDateString();
        $after = (int) $request->query('after', 0);

        $rows = Ticket::query()
            ->join('order_items', 'order_items.id', '=', 'tickets.order_item_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('ticket_types', 'ticket_types.id', '=', 'order_items.ticket_type_id')
            ->join('products', 'products.id', '=', 'ticket_types.product_id')
            ->leftJoin('users', 'users.id', '=', 'orders.user_id')
            ->leftJoin('ticket_checkins', fn ($j) => $j->on('ticket_checkins.ticket_id', '=', 'tickets.id')->whereDate('ticket_checkins.checkin_date', $today))
            ->when($eoId !== null, fn ($q) => $q->where('orders.eo_id', $eoId))
            ->whereIn('orders.status', [Order::PAID, Order::SENT])
            ->where('tickets.status', 'valid')
            ->where('tickets.id', '>', $after)
            ->where(fn ($q) => $q
                ->where(fn ($d) => $d->where('ticket_types.pass_type', 'daily')->whereDate('ticket_types.valid_date', $today))
                ->orWhere(fn ($r) => $r->where('ticket_types.pass_type', '!=', 'daily')
                    ->where(fn ($s) => $s->whereNull('products.start_at')->orWhereDate('products.start_at', '<=', $today))
                    ->where(fn ($e) => $e->whereNull('products.end_at')->orWhereDate('products.end_at', '>=', $today))))
            ->orderBy('tickets.id')
            ->limit(self::MANIFEST_PAGE)
            ->get([
                'tickets.id', 'tickets.qr_token', 'tickets.ticket_code', 'tickets.quantity',
                'orders.buyer_name', 'users.name as user_name', 'orders.source',
                'order_items.product_name_snapshot', 'order_items.ticket_type_name_snapshot',
                'ticket_types.pass_type', 'ticket_checkins.checked_in_at as used_at',
            ]);

        return response()->json([
            'today' => $today,
            'tickets' => $rows->map(fn ($r) => [
                't' => $r->qr_token,
                'c' => $r->ticket_code,
                'q' => (int) $r->quantity,
                'b' => $r->buyer_name ?? $r->user_name,
                'e' => $r->product_name_snapshot,
                'y' => $r->ticket_type_name_snapshot,
                'v' => $r->pass_type === 'full' ? 'Semua hari' : 'Hari ini',
                's' => $r->source === 'online' ? 'Online' : strtoupper($r->source),
                'u' => $r->used_at ? \Illuminate\Support\Carbon::parse($r->used_at)->format('H:i') : null,
            ])->values(),
            'next' => $rows->count() === self::MANIFEST_PAGE ? $rows->last()->id : null,
        ]);
    }

    public function sync(Request $request, ScanService $scanner): JsonResponse
    {
        $data = $request->validate([
            'scans' => ['required', 'array', 'max:200'],
            'scans.*.code' => ['required', 'string', 'max:100'],
            'scans.*.scanned_at' => ['nullable', 'string', 'max:40'],
        ]);

        return response()->json(['results' => $scanner->sync($request->user(), $data['scans'], $request->userAgent())]);
    }
}
