<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;

/** Angka pendapatan untuk dashboard. eoId null = seluruh platform (admin). */
class RevenueReport
{
    public static function totals(?int $eoId, ?string $from = null, ?string $to = null): array
    {
        $admin = $eoId === null;
        $t = array_fill_keys(['online', 'offline', 'gross', 'platform', 'midtrans', 'admin_midtrans', 'net', 'eo_share', 'platform_net', 'fee_online', 'fee_ots', 'fee_service'], 0.0);

        $orders = Order::whereIn('status', Order::REVENUE_STATUSES)
            ->when(! $admin, fn ($q) => $q->ownedBy($eoId))
            // Filter memakai tanggal bayar, sama dengan grafik dan tab Pembayaran.
            ->when($from || $to, fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('status', Payment::PAID)
                ->when($from, fn ($d) => $d->whereDate('paid_at', '>=', $from))
                ->when($to, fn ($d) => $d->whereDate('paid_at', '<=', $to))))
            ->with('payments');

        foreach ($orders->lazyById(500) as $order) {
            $m = $order->money($admin);
            $t[$order->source === 'online' ? 'online' : 'offline'] += $m['gross'];
            // Rincian fee platform: online + OTS (termasuk upgrade) + biaya layanan pembeli (hanya admin).
            $t[$order->source === 'online' ? 'fee_online' : 'fee_ots'] += $order->platformFee();
            $t['fee_service'] += $admin ? (float) $order->admin_fee : 0;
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
