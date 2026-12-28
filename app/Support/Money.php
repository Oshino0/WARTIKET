<?php

namespace App\Support;

class Money
{
    /** Uang masuk "+" hijau, uang keluar "−" merah, nol polos. Gross tidak memakai ini. */
    public static function signed(float|int $value): \Illuminate\Support\HtmlString
    {
        $value = round((float) $value, 2);
        [$class, $sign] = match (true) {
            $value > 0 => ['plus', '+'],
            $value < 0 => ['minus', '−'],
            default => ['', ''],
        };

        return new \Illuminate\Support\HtmlString('<span class="'.$class.'">'.$sign.self::rp(abs($value)).'</span>');
    }

    public static function rp(float|int|string|null $value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }
}
