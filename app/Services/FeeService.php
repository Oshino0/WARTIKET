<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeeSettlement;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Fee platform atas uang yang diterima EO langsung (OTS dan upgrade). */
class FeeService
{
    private static function unpaidOrders(?int $eoId = null)
    {
        return Order::whereNotNull('eo_id')->where('source', '!=', 'online')
            ->whereIn('status', Order::REVENUE_STATUSES)->whereNull('fee_settlement_id')
            ->when($eoId, fn ($q) => $q->where('eo_id', $eoId));
    }

    /** @return array<int, float> eo_id => fee yang belum dibayar */
    public static function unpaid(?int $eoId = null): array
    {
        $out = [];
        foreach (self::unpaidOrders($eoId)->lazyById(500) as $order) {
            $out[$order->eo_id] = round(($out[$order->eo_id] ?? 0) + $order->platformFee(), 2);
        }

        return array_filter($out);
    }

    /** $expected = angka yang dilihat admin; ditolak bila sudah ada transaksi baru. */
    public function settle(int $eoId, float $expected, int $adminId, ?string $note = null): FeeSettlement
    {
        return DB::transaction(function () use ($eoId, $expected, $adminId, $note) {
            $orders = self::unpaidOrders($eoId)->lockForUpdate()->get();
            $amount = round($orders->sum(fn (Order $o) => $o->platformFee()), 2);

            if ($amount <= 0 || abs($amount - $expected) >= 0.01) {
                throw ValidationException::withMessages(['fee' => 'Tagihan sudah berubah. Muat ulang halaman lalu coba lagi.']);
            }

            $settlement = FeeSettlement::create(['eo_id' => $eoId, 'created_by' => $adminId, 'amount' => $amount, 'note' => $note]);
            Order::whereKey($orders->modelKeys())->update(['fee_settlement_id' => $settlement->id]);
            AuditLog::record('eo.fee_settled', $settlement, ['eo_id' => $eoId, 'amount' => $amount]);

            return $settlement;
        });
    }
}
