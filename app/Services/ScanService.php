<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketCheckin;
use App\Models\TicketScan;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Gate validation. One indexed lookup plus one insert on the happy path. */
class ScanService
{
    public const VALID = 'valid';
    public const USED = 'used';
    public const WRONG_DAY = 'wrong_day';
    public const INVALID = 'invalid';

    /**
     * Find a ticket by QR token or printed code.
     * - EO / EO staff: only tickets whose order.eo_id matches.
     * - Platform admin (or when $eoId is null): any ticket on the platform.
     */
    public function find(string $code, ?int $eoId): ?Ticket
    {
        $code = trim($code);
        if ($code === '' || strlen($code) > 100) {
            return null;
        }

        $ticket = Ticket::with(['orderItem.order', 'orderItem.ticketType.product', 'checkins'])
            ->where(fn ($q) => $q->where('qr_token', $code)->orWhere('ticket_code', $code))
            ->first();

        if (! $ticket) {
            return null;
        }

        // Platform-wide scan (admin): no EO filter.
        if ($eoId === null) {
            return $ticket;
        }

        // Another EO's ticket is reported as "not found", never as "belongs to someone else".
        return $ticket->orderItem?->order?->eo_id === $eoId ? $ticket : null;
    }

    /** Time of the scan being processed (differs from now() when replaying an offline queue). */
    private ?Carbon $stamp = null;

    /** Scope for this operator: their EO id, or null when they may scan the whole platform. */
    private function scopeEoId(User $operator): ?int
    {
        if ($operator->isAdmin() || $operator->isOfficer()) {
            return null; // platform-wide
        }

        $eoId = $operator->ownerEoId();
        abort_unless($eoId, 403);

        return $eoId;
    }

    public function check(User $operator, string $code, ?string $device = null, ?Carbon $at = null): array
    {
        $eoId = $this->scopeEoId($operator);

        $now = ($at ?? now())->copy()->startOfSecond();
        $this->stamp = $now;
        $today = $now->copy()->startOfDay();
        $ticket = $this->find($code, $eoId);

        if (! $ticket) {
            return $this->respond($operator, null, self::INVALID, 'Tiket Tidak Valid', 'Kode tidak ditemukan atau bukan tiket event ini.', $device);
        }

        $item = $ticket->orderItem;
        $order = $item->order;
        $type = $item->ticketType;
        $info = $this->describe($ticket);

        if (! in_array($order->status, Order::REVENUE_STATUSES, true)) {
            return $this->respond($operator, $ticket, self::INVALID, 'Tiket Tidak Valid', 'Pembayaran belum lunas atau pesanan dibatalkan.', $device, $info);
        }

        if ($ticket->status !== 'valid') {
            return $this->respond($operator, $ticket, self::INVALID, 'Tiket Tidak Aktif', 'Tiket ini sudah diganti (upgrade) atau dinonaktifkan.', $device, $info);
        }

        if (! $type || ! $type->isValidOn($today)) {
            $message = $type?->pass_type === 'daily'
                ? 'Tiket hanya berlaku untuk tanggal '.$type->valid_date?->translatedFormat('d F Y').'.'
                : 'Tiket tidak berlaku hari ini ('.$this->range($type).').';

            return $this->respond($operator, $ticket, self::WRONG_DAY, 'Salah Hari', $message, $device, $info);
        }

        $already = $ticket->checkins->first(fn ($c) => $c->checkin_date->isSameDay($today));
        if ($already) {
            return $this->respond($operator, $ticket, self::USED, 'Tiket Sudah Dipakai', 'Tiket Sudah Dipakai pada pukul '.$already->checked_in_at->format('H:i').'.', $device, $info);
        }

        // The unique (ticket, day) key settles two gates scanning the same ticket at once.
        if (! $ticket->checkIn($today, $operator->id, $now)) {
            $ticket->load('checkins');
            $at = $ticket->checkins->first(fn ($c) => $c->checkin_date->isSameDay($today))?->checked_in_at ?? $now;

            return $this->respond($operator, $ticket, self::USED, 'Tiket Sudah Dipakai', 'Tiket Sudah Dipakai pada pukul '.$at->format('H:i').'.', $device, $info);
        }

        $ticket->load('checkins');

        return $this->respond($operator, $ticket, self::VALID, 'Valid – Silakan Masuk', $ticket->quantity.' orang masuk. Check-in pukul '.$now->format('H:i').'.', $device, $this->describe($ticket));
    }

    /**
     * Replay scans a gate recorded while offline. Safe to send twice: a scan whose check-in already
     * exists for this operator and instant is reported as valid again instead of "already used".
     *
     * @param  array<int, array{code: string, scanned_at?: string}>  $scans
     * @return array<int, array{code: string, result: string, title: string, message: string}>
     */
    public function sync(User $operator, array $scans, ?string $device = null): array
    {
        $eoId = $this->scopeEoId($operator);

        $out = [];
        foreach ($scans as $scan) {
            $code = (string) ($scan['code'] ?? '');
            $at = $this->clampTime($scan['scanned_at'] ?? null);

            $ticket = $this->find($code, $eoId);
            $replayed = $ticket && TicketCheckin::where('ticket_id', $ticket->id)
                ->where('checked_in_by', $operator->id)->where('checked_in_at', $at->toDateTimeString())->exists();

            $r = $replayed
                ? ['result' => self::VALID, 'title' => 'Sudah tersinkron', 'message' => 'Check-in ini sudah tercatat.']
                : $this->check($operator, $code, $device, $at);

            $out[] = ['code' => $ticket?->ticket_code ?? $code, 'result' => $r['result'], 'title' => $r['title'], 'message' => $r['message']];
        }

        return $out;
    }

    /** A device clock can be wrong: never accept the future, and ignore absurdly old timestamps. */
    private function clampTime(?string $iso): Carbon
    {
        try {
            $at = $iso ? Carbon::parse($iso)->setTimezone(config('app.timezone')) : now();
        } catch (\Throwable) {
            return now()->startOfSecond();
        }

        return ($at->isFuture() || $at->lt(now()->subDays(7)) ? now() : $at)->startOfSecond();
    }

    private function describe(Ticket $ticket): array
    {
        $item = $ticket->orderItem;
        $order = $item->order;
        $type = $item->ticketType;

        $valid = match ($type?->pass_type) {
            'daily' => $type->valid_date?->translatedFormat('l, d F Y'),
            'full' => 'Semua hari ('.$this->range($type).')',
            default => $this->range($type),
        };

        $history = $ticket->checkins->sortBy('checkin_date')->values()
            ->map(fn ($c, $i) => 'Check-in '.$c->checkin_date->translatedFormat('d M').' '.$c->checked_in_at->format('H:i'))->all();

        return [
            'code' => $ticket->ticket_code,
            'quantity' => $ticket->quantity,
            'buyer' => $order->buyer_name ?? $order->user?->name,
            'event' => $item->product_name_snapshot,
            'type' => $item->ticket_type_name_snapshot,
            'valid_for' => $valid,
            'source' => $order->source === 'ots' ? 'OTS' : 'Online',
            'history' => $history,
        ];
    }

    private function range($type): string
    {
        $p = $type?->product;
        if (! $p?->start_at) {
            return 'tanggal acara';
        }

        $a = $p->start_at->translatedFormat('d M Y');
        $b = $p->end_at?->translatedFormat('d M Y');

        return $b && $b !== $a ? "$a – $b" : $a;
    }

    private function respond(User $operator, ?Ticket $ticket, string $result, string $title, string $message, ?string $device, ?array $info = null): array
    {
        TicketScan::create([
            'ticket_id' => $ticket?->id,
            'officer_id' => $operator->id,
            'result' => $result,
            'scanned_at' => $this->stamp ?? now(),
            'device_info' => $device ? substr($device, 0, 250) : null,
        ]);

        return ['result' => $result, 'title' => $title, 'message' => $message, 'ticket' => $info];
    }
}
