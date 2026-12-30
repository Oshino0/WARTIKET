<?php

namespace App\Support;

use Closure;

/** Nomor telepon disimpan sebagai +<kode negara><nomor>, mis. +6281234567890. */
class Phone
{
    public const DEFAULT_CODE = '62';

    /** kode => [bendera (public/images/flags), nama negara] */
    public const CODES = [
        '62' => ['id', 'Indonesia'],
        '60' => ['my', 'Malaysia'],
        '65' => ['sg', 'Singapura'],
        '673' => ['bn', 'Brunei Darussalam'],
        '66' => ['th', 'Thailand'],
        '63' => ['ph', 'Filipina'],
        '84' => ['vn', 'Vietnam'],
        '670' => ['tl', 'Timor Leste'],
        '61' => ['au', 'Australia'],
        '81' => ['jp', 'Jepang'],
        '82' => ['kr', 'Korea Selatan'],
        '86' => ['cn', 'Tiongkok'],
        '852' => ['hk', 'Hong Kong'],
        '886' => ['tw', 'Taiwan'],
        '91' => ['in', 'India'],
        '966' => ['sa', 'Arab Saudi'],
        '971' => ['ae', 'Uni Emirat Arab'],
        '44' => ['gb', 'Inggris Raya'],
        '31' => ['nl', 'Belanda'],
        '49' => ['de', 'Jerman'],
        '33' => ['fr', 'Prancis'],
        '1' => ['us', 'Amerika Serikat / Kanada'],
    ];

    /** Gabungkan kode negara dan isian pengguna. Isian berawalan "+" atau "00" dianggap sudah lengkap. */
    public static function normalize(string $code, string $number): ?string
    {
        $number = trim($number);
        $digits = preg_replace('/\D/', '', $number);
        if ($number === '') {
            return null;
        }
        // Huruf atau simbol aneh dibiarkan apa adanya supaya ditolak validasi.
        if (! preg_match('/^\+?[0-9\s().-]+$/', $number) || $digits === '') {
            return $number;
        }
        if (str_starts_with($number, '+')) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '00')) {
            return '+'.substr($digits, 2);
        }
        $code = isset(self::CODES[$code]) ? $code : self::DEFAULT_CODE;
        // "62812..." tanpa "+" jangan sampai jadi +6262812...
        if ($code === '62' && str_starts_with($digits, '62') && strlen($digits) >= 10) {
            return '+'.$digits;
        }

        return '+'.$code.ltrim($digits, '0');
    }

    /** Pecah nomor tersimpan (format baru maupun lama "08...") untuk ditampilkan di form. */
    public static function split(?string $stored): array
    {
        $stored = trim((string) $stored);
        $digits = preg_replace('/\D/', '', $stored);

        if (str_starts_with($stored, '+')) {
            // Kode tidak saling menjadi awalan, jadi paling banyak satu yang cocok.
            foreach (array_keys(self::CODES) as $code) {
                if (str_starts_with($digits, (string) $code)) {
                    return [(string) $code, substr($digits, strlen((string) $code))];
                }
            }

            return [self::DEFAULT_CODE, $stored]; // kode di luar daftar: tampilkan utuh
        }
        if (str_starts_with($digits, '62') && strlen($digits) >= 10) {
            return ['62', substr($digits, 2)];
        }

        return [self::DEFAULT_CODE, ltrim($stored, '0')];
    }

    /** Bagian nomor tanpa 0 / +62 di depan, agar pencarian cocok dengan format lama dan baru. */
    public static function searchTerm(string $term): ?string
    {
        if (! preg_match('/^\+?[0-9\s().-]{6,}$/', $term)) {
            return null;
        }
        $digits = preg_replace('/^(62|0+)/', '', preg_replace('/\D/', '', $term));

        return strlen($digits) >= 5 ? $digits : null;
    }

    /** Untuk CSV: diawali "(" supaya Excel tidak menganggapnya rumus atau angka. */
    public static function export(?string $phone): ?string
    {
        if (! $phone || ! str_starts_with($phone, '+')) {
            return $phone;
        }
        [$code, $number] = self::split($phone);

        return str_starts_with($number, '+') ? $phone : "(+$code) $number";
    }

    /**
     * Nomor +<kode><nomor> yang masuk akal: 8-15 digit, tanpa deretan 7 angka kembar,
     * dan nomor Indonesia harus nomor seluler (08...).
     */
    public static function isValid(string $phone): bool
    {
        if (! preg_match('/^\+[1-9][0-9]{7,14}$/', $phone) || preg_match('/(\d)\1{6}/', $phone)) {
            return false;
        }

        return ! str_starts_with($phone, '+62') || preg_match('/^\+628[0-9]{7,11}$/', $phone) === 1;
    }

    /** Aturan panjang hanya untuk form berkode negara, supaya data lama tidak ikut ditolak. */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (request()->has($attribute.'_code') && ! self::isValid((string) $value)) {
                $fail('Nomor telepon tidak valid. Periksa kode negara dan nomornya.');
            }
        };
    }
}
