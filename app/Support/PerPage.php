<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Jumlah baris per halaman pada tabel backoffice. */
class PerPage
{
    public const OPTIONS = [10, 20, 50, 100];

    public const DEFAULT = 20;

    public static function from(Request $request): int
    {
        $value = (int) $request->query('per_page', self::DEFAULT);

        return in_array($value, self::OPTIONS, true) ? $value : self::DEFAULT;
    }
}
