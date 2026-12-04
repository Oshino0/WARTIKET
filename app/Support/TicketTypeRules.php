<?php

namespace App\Support;

use App\Models\Product;
use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Validation for the day/pass fields shared by the Admin and EO ticket type forms. */
class TicketTypeRules
{
    /** @return array{pass_type: string, valid_date: ?string} */
    public static function validate(Request $request, Product $product): array
    {
        $allowed = $product->is_multi_day ? [TicketType::DAILY, TicketType::FULL] : [TicketType::SINGLE];
        $data = $request->validate([
            'pass_type' => ['required', Rule::in($allowed)],
            'valid_date' => ['nullable', 'date'],
        ]);

        if ($data['pass_type'] !== TicketType::DAILY) {
            $data['valid_date'] = null;

            return $data;
        }

        if (empty($data['valid_date'])) {
            throw ValidationException::withMessages(['valid_date' => 'Pilih tanggal berlaku untuk tiket harian.']);
        }

        $date = \Illuminate\Support\Carbon::parse($data['valid_date'])->startOfDay();
        if (($product->start_at && $date->lt($product->start_at->copy()->startOfDay()))
            || ($product->end_at && $date->gt($product->end_at->copy()->startOfDay()))) {
            throw ValidationException::withMessages(['valid_date' => 'Tanggal harus berada dalam rentang tanggal acara.']);
        }

        return $data;
    }
}
