<?php

namespace App\Http\Middleware;

use App\Support\Phone;
use Closure;
use Illuminate\Http\Request;

/** Satukan pilihan kode negara dan nomor sebelum validasi, untuk semua form. */
class NormalizePhone
{
    private const FIELDS = ['phone', 'buyer_phone'];

    public function handle(Request $request, Closure $next)
    {
        foreach (self::FIELDS as $field) {
            $code = $request->input($field.'_code');
            $number = $request->input($field);
            if (is_string($code) && is_string($number)) {
                $request->merge([$field => Phone::normalize($code, $number)]);
            }
        }

        return $next($request);
    }
}
