<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Mutasi pembayaran: dipakai tabel, ringkasan, dan ekspor supaya angkanya selalu sama. */
class Statement
{
    public const SOURCES = ['online' => 'Online', 'ots' => 'OTS', 'upgrade' => 'Upgrade'];

    public const CHANNELS = ['qris' => 'QRIS', 'bank_transfer' => 'Bank Transfer', 'echannel' => 'Mandiri Bill', 'gopay' => 'GoPay', 'shopeepay' => 'ShopeePay', 'credit_card' => 'Kartu Kredit', 'cstore' => 'Gerai Retail', 'cash' => 'Tunai'];

    /** $eoId null = admin (seluruh platform). */
    public static function query(Request $request, ?int $eoId = null)
    {
        $get = fn (string $key) => is_string($v = $request->query($key)) ? trim($v) : '';
        $admin = $eoId === null;

        return Payment::query()
            ->with(['order.payments', 'order.user', 'order.items', 'withdrawals.eo'])
            ->where('status', Payment::PAID)
            ->whereHas('order', function ($o) use ($get, $admin, $eoId, $request): void {
                $o->search($get('q'))
                    ->when(! $admin, fn ($q) => $q->ownedBy($eoId))
                    ->when($get('source'), fn ($q, $s) => $q->where('source', $s))
                    ->when($admin && $get('eo') !== '', fn ($q) => $get('eo') === 'platform' ? $q->whereNull('eo_id') : $q->where('eo_id', (int) $get('eo')))
                    ->when(! $admin && $get('product_id'), fn ($q) => $q->whereHas('items.ticketType', fn ($t) => $t->withTrashed()->where('product_id', (int) $request->query('product_id'))));
            })
            ->when($get('channel'), fn ($q, $c) => $q->where('payment_method', 'like', $c.'%'))
            ->when($get('from'), fn ($q, $d) => $q->whereDate('paid_at', '>=', $d))
            ->when($get('to'), fn ($q, $d) => $q->whereDate('paid_at', '<=', $d))
            ->when($admin && $request->boolean('review'), fn ($q) => $q->where('needs_review', true))
            ->orderByDesc('paid_at')->orderByDesc('id');
    }

    /**
     * Admin: jumlah = uang yang dibayar pembeli. EO: jumlah = harga tiket.
     * Pembayaran yang perlu ditinjau / tidak dihitung pendapatan tidak punya angka bersih.
     */
    public static function row(Payment $payment, bool $admin): array
    {
        $order = $payment->order;
        $m = $order->money($admin);
        $duplicate = $payment->needs_review && $order->payments->where('status', Payment::PAID)->count() > 1;
        $counted = $m['counted'] && ! $duplicate;

        $amount = $admin || $duplicate ? (float) $payment->amount : $m['gross'];
        $platform = $counted ? $m['platform'] : 0.0;
        $midtrans = $payment->gatewayFee();

        return [
            'amount' => $amount, 'platform' => $platform, 'midtrans' => $midtrans, 'counted' => $counted,
            'admin_midtrans' => $order->adminMidtrans($midtrans),
            'net' => match (true) {
                ! $counted => 0.0,
                $admin => $order->adminNet($amount, $platform, $midtrans),
                default => round($amount - $platform - $midtrans, 2),
            },
        ];
    }

    public static function summary($query, bool $admin): array
    {
        $total = ['amount' => 0.0, 'platform' => 0.0, 'platform_online' => 0.0, 'platform_ots' => 0.0, 'midtrans' => 0.0, 'admin_midtrans' => 0.0, 'net' => 0.0, 'count' => 0, 'skipped' => 0, 'days' => []];

        foreach ((clone $query)->lazy(500) as $payment) {
            $row = self::row($payment, $admin);
            // Pembayaran ganda / tidak dihitung tetap tampil di tabel, tapi tidak masuk total.
            if (! $row['counted']) {
                $total['skipped']++;

                continue;
            }
            $total[$payment->order->source === 'online' ? 'platform_online' : 'platform_ots'] += $row['platform'];
            foreach (['amount', 'platform', 'midtrans', 'admin_midtrans', 'net'] as $key) {
                $total[$key] += $row[$key];
            }
            $total['count']++;

            $day = ($payment->paid_at ?? $payment->created_at)->toDateString();
            $total['days'][$day]['amount'] = ($total['days'][$day]['amount'] ?? 0) + $row['amount'];
            $total['days'][$day]['fee'] = ($total['days'][$day]['fee'] ?? 0) + $row['platform'] + $row['midtrans'];
        }

        return $total;
    }

    /**
     * Batang grafik: per hari (default 14 hari terakhir), atau per bulan bila rentang > 31 hari.
     *
     * @return array<int, array{label: string, amount: float, fee: float}>
     */
    public static function chart(array $days, mixed $from = null, mixed $to = null): array
    {
        $parse = fn (mixed $v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::parse($v) : null;
        $end = $parse($to) ?? today();
        $start = $parse($from) ?? $end->copy()->subDays(13);
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $monthly = $start->diffInDays($end) > 31;
        $start = $monthly ? $start->copy()->startOfMonth() : $start->copy();
        $bars = [];
        for ($d = $start; $d->lte($end); $monthly ? $d->addMonthNoOverflow() : $d->addDay()) {
            $key = $d->format($monthly ? 'Y-m' : 'Y-m-d');
            $bars[$key] = ['label' => $d->translatedFormat($monthly ? 'M y' : 'd/m'), 'amount' => 0.0, 'fee' => 0.0];
        }
        foreach ($days as $day => $v) {
            $key = $monthly ? substr($day, 0, 7) : $day;
            if (isset($bars[$key])) {
                $bars[$key]['amount'] += $v['amount'];
                $bars[$key]['fee'] += $v['fee'];
            }
        }

        return array_values($bars);
    }

    public static function withdrawLabel(Payment $payment): string
    {
        if (! $payment->order->eo_id) {
            return '–'; // event milik platform, tidak ada withdraw
        }

        return $payment->withdrawals->sortByDesc('id')->first()?->label()
            ?? (in_array($payment->order->source, ['ots', 'upgrade'], true) ? 'Diterima di lokasi' : 'Belum diajukan');
    }
}
