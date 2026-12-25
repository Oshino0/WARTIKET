<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Withdrawal;
use Illuminate\Http\Request;

/** Saldo tarik dan daftar transaksi satu EO. */
class EoReport
{
    /** Total yang sudah ditarik atau masih diproses. */
    public static function paidOut(?int $eoId = null): float
    {
        return round((float) Withdrawal::when($eoId, fn ($q) => $q->where('eo_id', $eoId))
            ->whereIn('status', Withdrawal::BALANCE_STATUSES)->sum('amount'), 2);
    }

    /** Filter shared by the orders list and its CSV export. */
    public static function filteredOrders(int $eoId, Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        return Order::ownedBy($eoId)
            ->with(['user', 'items', 'payments'])
            ->whereIn('status', Order::REVENUE_STATUSES)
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
