<?php

namespace App\Support;

use App\Models\TicketType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Filter waktu, harga, dan urutan di halaman Jelajahi. Isian ngawur dari URL diabaikan. */
class CatalogFilter
{
    public const TIMES = ['' => 'Kapan saja', 'today' => 'Hari ini', 'week' => '7 hari ke depan', 'weekend' => 'Akhir pekan ini', 'month' => '30 hari ke depan'];

    /** nilai => [label, harga minimum, harga maksimum] */
    public const PRICES = [
        '' => ['Semua harga', null, null],
        'u100' => ['Sampai Rp100.000', null, 100000],
        '100-300' => ['Rp100.000 – Rp300.000', 100000, 300000],
        'o300' => ['Rp300.000 ke atas', 300000, null],
    ];

    public const SORTS = ['' => 'Jadwal terdekat', 'cheap' => 'Harga termurah', 'expensive' => 'Harga termahal', 'new' => 'Baru ditambahkan'];

    public string $time;
    public string $price;
    public string $sort;
    public ?Carbon $from;
    public ?Carbon $to;
    public ?int $min;
    public ?int $max;

    public function __construct(Request $request)
    {
        $text = fn (string $key) => is_string($value = $request->query($key)) ? trim($value) : '';
        $pick = fn (string $key, array $options) => array_key_exists($value = $text($key), $options) ? $value : '';

        $this->time = $pick('time', self::TIMES);
        $this->price = $pick('price', self::PRICES);
        $this->sort = $pick('sort', self::SORTS);

        // Tanggal harus YYYY-MM-DD yang benar-benar ada.
        $date = function (string $value): ?Carbon {
            return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? Carbon::parse($value) : null;
        };
        // Rupiah boleh ditulis 150000 atau 150.000. "-", huruf, dan minus diabaikan.
        $money = fn (string $value): ?int => preg_match('/^(\d{1,9}|\d{1,3}(\.\d{3}){1,2})$/', $value)
            ? (int) str_replace('.', '', $value) : null;

        [$this->from, $this->to] = [$date($text('from')), $date($text('to'))];
        if ($this->from && $this->to && $this->from->gt($this->to)) {
            [$this->from, $this->to] = [$this->to, $this->from];
        }
        [$this->min, $this->max] = [$money($text('min')), $money($text('max'))];
        if ($this->min !== null && $this->max !== null && $this->min > $this->max) {
            [$this->min, $this->max] = [$this->max, $this->min];
        }
    }

    public function customDate(): bool
    {
        return $this->from !== null || $this->to !== null;
    }

    public function customPrice(): bool
    {
        return $this->min !== null || $this->max !== null;
    }

    public function active(): bool
    {
        return $this->time !== '' || $this->price !== '' || $this->sort !== '' || $this->customDate() || $this->customPrice();
    }

    public function apply(Builder $query): Builder
    {
        // Isian manual mengalahkan pilihan cepat.
        [$from, $to] = $this->customDate() ? [$this->from?->copy(), $this->to?->copy()] : $this->range();
        if ($from) {
            $query->whereRaw('COALESCE(end_at, start_at) >= ?', [$from->startOfDay()->toDateTimeString()]);
        }
        if ($to) {
            $query->where('start_at', '<=', $to->endOfDay());
        }

        // Harga acuan sama dengan "Mulai Rp..." di kartu: tiket aktif termurah.
        $lowest = TicketType::query()->selectRaw('MIN(price)')
            ->whereColumn('product_id', 'products.id')->where('status', TicketType::ACTIVE);
        [$min, $max] = $this->customPrice() ? [$this->min, $this->max] : array_slice(self::PRICES[$this->price], 1);
        if ($min !== null) {
            $query->where($lowest->clone(), '>=', $min);
        }
        if ($max !== null) {
            $query->where($lowest->clone(), '<=', $max);
        }

        if ($this->sort === 'cheap' || $this->sort === 'expensive') {
            $base = $lowest->clone()->toBase();
            $query->orderByRaw('('.$base->toSql().') IS NULL', $base->getBindings())
                ->orderBy($lowest->clone(), $this->sort === 'cheap' ? 'asc' : 'desc');
        } elseif ($this->sort === 'new') {
            $query->latest();
        }

        return $query->orderByRaw('start_at IS NULL')->orderBy('start_at')->orderBy('id');
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function range(): array
    {
        $today = today();

        return match ($this->time) {
            'today' => [$today, $today->copy()],
            'week' => [$today, $today->copy()->addDays(6)],
            // Sabtu–Minggu terdekat; kalau hari ini Minggu, cukup hari ini.
            'weekend' => $today->isSunday()
                ? [$today, $today->copy()]
                : [$saturday = $today->copy()->addDays(6 - $today->dayOfWeek), $saturday->copy()->addDay()],
            'month' => [$today, $today->copy()->addDays(29)],
            default => [null, null],
        };
    }
}
