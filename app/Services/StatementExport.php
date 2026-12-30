<?php

namespace App\Services;

use App\Support\Csv;

class StatementExport
{
    public static function statement($query, bool $admin)
    {
        $rows = (function () use ($query, $admin) {
            foreach ($query->lazy(500) as $payment) {
                $order = $payment->order;
                $row = Statement::row($payment, $admin);
                $line = [
                    ($payment->paid_at ?? $payment->created_at)->format('Y-m-d H:i'),
                    $order->order_number,
                    $payment->reference_id,
                    Statement::SOURCES[$order->source] ?? $order->source,
                    $payment->channel(),
                    $payment->label(),
                    ...self::money($row['amount'], $row['platform'], $admin ? $row['admin_midtrans'] : $row['midtrans'], $row['counted'] ? $row['net'] : null, $admin),
                    $order->buyer_name ?? $order->user?->name,
                    $order->buyer_email ?? $order->user?->email,
                    \App\Support\Phone::export($order->buyer_phone ?? $order->user?->phone),
                    $order->items->map(fn ($i) => $i->ticket_type_name_snapshot.' x '.$i->quantity)->implode(', '),
                ];

                // Kolom Withdraw hanya untuk EO.
                yield $admin ? $line : [...$line, Statement::withdrawLabel($payment)];
            }
        })();

        $header = ['Tanggal bayar', 'No. Pesanan', 'Order ID Midtrans', 'Sumber', 'Channel', 'Status', 'Gross', 'Fee platform', 'Fee Midtrans', 'Fee', 'Bersih', 'Nama', 'Email', 'Telepon', 'Tiket'];

        return Csv::download('mutasi', $admin ? $header : [...$header, 'Withdraw'], $rows);
    }

    /** Fee bertanda sama seperti di tabel: admin platform +, EO platform −; Midtrans selalu −. */
    private static function money(float $gross, float $platform, float $midtrans, ?float $net, bool $admin): array
    {
        $platform = $admin ? $platform : 0.0 - $platform;
        $midtrans = 0.0 - $midtrans;

        return [$gross, $platform, $midtrans, $net === null ? '' : round($platform + $midtrans, 2), $net ?? ''];
    }

    /** Satu baris per pesanan, kolom uangnya sama dengan tab Pesanan. */
    public static function orders($query, bool $admin)
    {
        $rows = (function () use ($query, $admin) {
            foreach ($query->lazy(500) as $order) {
                $m = $order->money($admin);
                $money = self::money($m['gross'], $m['platform'], $admin ? $m['admin_midtrans'] : $m['midtrans'], $m['counted'] ? $m[$admin ? 'admin_net' : 'net'] : null, $admin);
                if (! $m['counted']) {
                    $money = [$m['gross'], '', '', '', ''];
                }

                $line = [
                    $order->created_at->format('Y-m-d H:i'),
                    $order->order_number,
                    Statement::SOURCES[$order->source] ?? $order->source,
                    $order->label(),
                    ...$money,
                    $order->buyer_name ?? $order->user?->name,
                    $order->buyer_email ?? $order->user?->email,
                    \App\Support\Phone::export($order->buyer_phone ?? $order->user?->phone),
                    $order->items->pluck('product_name_snapshot')->unique()->implode(', '),
                    $order->items->map(function ($i) {
                        $type = $i->ticketType;
                        $day = match ($type?->pass_type) {
                            'daily' => ' ('.$type->valid_date?->format('Y-m-d').')',
                            'full' => ' (semua hari)',
                            default => '',
                        };

                        return $i->ticket_type_name_snapshot.$day.' x '.$i->quantity;
                    })->implode(', '),
                ];

                yield $admin ? [...$line, $order->eo?->organization_name ?? 'Platform'] : $line;
            }
        })();

        $header = ['Tanggal', 'No. Pesanan', 'Sumber', 'Status', 'Gross', 'Fee platform', 'Fee Midtrans', 'Fee', 'Bersih', 'Nama', 'Email', 'Telepon', 'Event', 'Tiket'];

        return Csv::download('pesanan', $admin ? [...$header, 'EO'] : $header, $rows);
    }

    public static function withdrawals($query, bool $admin)
    {
        $rows = (function () use ($query, $admin) {
            foreach ($query->lazy(500) as $w) {
                $row = [$w->created_at->format('Y-m-d H:i'), (float) $w->amount, $w->label(), $w->paid_at?->format('Y-m-d H:i'), $w->admin_note];
                yield $admin ? [...$row, $w->eo?->organization_name ?: $w->eo?->name, $w->beneficiary_name, $w->beneficiary_bank] : $row;
            }
        })();

        $header = ['Tanggal', 'Jumlah', 'Status', 'Ditransfer', 'Catatan admin'];

        return Csv::download('withdraw', $admin ? [...$header, 'EO', 'Nama rekening', 'Bank'] : $header, $rows);
    }
}
