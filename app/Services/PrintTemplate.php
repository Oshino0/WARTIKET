<?php

namespace App\Services;

use App\Models\Setting;

/** Tampilan cetak tiket OTS, disimpan per EO. */
class PrintTemplate
{
    public const PAPERS = ['58mm' => 'Thermal 58 mm', '80mm' => 'Thermal 80 mm', 'a4' => 'A4'];

    public const DEFAULTS = ['footer' => '', 'paper' => '58mm', 'qr_size' => 160, 'show_buyer' => true];

    public static function for(int $eoId): array
    {
        $saved = json_decode((string) Setting::get("print_template:$eoId", '{}'), true);

        return array_merge(self::DEFAULTS, is_array($saved) ? $saved : []);
    }

    public static function save(int $eoId, array $values): void
    {
        Setting::put("print_template:$eoId", json_encode($values));
    }
}
