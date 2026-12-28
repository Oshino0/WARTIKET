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
        return Order::ownedBy($eoId)
            ->with(['user', 'items.tickets', 'payments'])
            ->whereIn('status', Order::REVENUE_STATUSES)
            ->when(in_array($request->query('source'), ['online', 'ots', 'upgrade'], true), fn ($q) => $q->where('source', $request->query('source')))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->query('product_id'), fn ($q, $id) => $q->whereHas('items.ticketType', fn ($t) => $t->withTrashed()->where('product_id', $id)))
            ->when($request->query('day'), fn ($q, $day) => $q->whereHas('items.ticketType', fn ($t) => $t->withTrashed()
                ->where(fn ($w) => $w->whereDate('valid_date', $day)->orWhere('pass_type', 'full'))))
            ->search($request->query('q'))
            ->latest('id');
    }
}
