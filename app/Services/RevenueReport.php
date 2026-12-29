<?php

namespace App\Services;

use App\Models\Order;

/** Angka pendapatan untuk dashboard. eoId null = seluruh platform (admin). */
class RevenueReport
{
    public static function totals(?int $eoId, ?string $from = null, ?string $to = null): array
    {
        $admin = $eoId === null;
        $t = array_fill_keys(['online', 'offline', 'gross', 'platform', 'midtrans', 'admin_midtrans', 'net', 'eo_share', 'platform_net', 'fee_offline'], 0.0);

        $orders = Order::whereIn('status', Order::REVENUE_STATUSES)
            ->when(! $admin, fn ($q) => $q->ownedBy($eoId))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->with('payments');

        foreach ($orders->lazyById(500) as $order) {
            $m = $order->money($admin);
            $t[$order->source === 'online' ? 'online' : 'offline'] += $m['gross'];
            if ($order->eo_id && $order->source !== 'online') {
                $t['fee_offline'] += $order->platformFee();
            }
            foreach (['gross', 'platform', 'midtrans', 'net'] as $key) {
                $t[$key] += $m[$key];
            }
            if ($admin) {
                $t['eo_share'] += $order->eo_id ? $m['net'] : 0;
                $t['platform_net'] += $m['admin_net'];
                $t['admin_midtrans'] += $m['admin_midtrans'];
            }
        }

        return array_map(fn ($v) => round($v, 2), $t);
    }
}
