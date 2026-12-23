<?php

namespace App\Services;

use App\Models\EoPayout;
use App\Models\Order;
use App\Models\Withdrawal;
use Illuminate\Http\Request;

/** Revenue figures for one EO. Commission uses each order's own snapshotted rate. */
class EoReport
{
    public const PAID_STATUSES = Order::REVENUE_STATUSES;

    /** @return array{gross: float, commission: float, net: float, orders: int} */
    public static function summary(int $eoId, ?string $from = null, ?string $to = null, ?string $source = null): array
    {
        $row = Order::ownedBy($eoId)
            ->whereIn('status', self::PAID_STATUSES)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->when($source, fn ($q) => $q->where('source', $source))
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(subtotal), 0) as gross, COALESCE(SUM(ROUND(subtotal * commission_rate / 100, 2)), 0) as commission')
            ->first();

        $gross = round((float) $row->gross, 2);
        $commission = round((float) $row->commission, 2);

        return ['gross' => $gross, 'commission' => $commission, 'net' => round($gross - $commission, 2), 'orders' => (int) $row->n];
    }

    public static function paidOut(int $eoId): float
    {
        return round(
            (float) EoPayout::where('eo_id', $eoId)->sum('amount')
            + (float) Withdrawal::where('eo_id', $eoId)->whereIn('status', Withdrawal::BALANCE_STATUSES)->sum('amount'),
            2
        );
    }

    /** Filter shared by the orders list and its CSV export. */
    public static function filteredOrders(int $eoId, Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        return Order::ownedBy($eoId)
            ->with(['user', 'items.ticketType'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when(in_array($request->query('source'), ['online', 'ots', 'upgrade'], true), fn ($q) => $q->where('source', $request->query('source')))
            ->when($request->query('product_id'), fn ($q, $id) => $q->whereHas('items.ticketType', fn ($t) => $t->withTrashed()->where('product_id', $id)))
            ->when($request->query('day'), fn ($q, $day) => $q->whereHas('items.ticketType', fn ($t) => $t->withTrashed()
                ->where(fn ($w) => $w->whereDate('valid_date', $day)->orWhere('pass_type', 'full'))))
            ->when($search !== '', fn ($q) => $q->where(fn ($m) => $m->where('order_number', 'like', "%$search%")
                ->orWhere('buyer_name', 'like', "%$search%")
                ->orWhere('buyer_email', 'like', "%$search%")
                ->orWhere('buyer_phone', 'like', "%$search%")))
            ->latest('id');
    }
}
