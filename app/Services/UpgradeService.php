<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TicketCheckin;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Raises a ticket to a higher class on site. The old ticket is retired (its seat goes back to
 * stock), a new ticket with a new barcode is issued, and only the price difference is charged.
 */
class UpgradeService
{
    /** @return Collection<int, Ticket> Tickets matching a ticket code, QR token or order number. */
    public function lookup(string $code, int $eoId, ScanService $scanner): Collection
    {
        $code = trim($code);
        if ($code === '') {
            return collect();
        }

        $with = ['orderItem.order', 'orderItem.ticketType.product', 'checkins'];

        if ($ticket = $scanner->find($code, $eoId)) {
            return collect([$ticket]);
        }

        $order = Order::ownedBy($eoId)->where('order_number', $code)->first();

        return $order
            ? Ticket::with($with)->whereHas('orderItem', fn ($q) => $q->where('order_id', $order->id))->orderBy('id')->get()
            : collect();
    }

    /** Why this ticket cannot be upgraded right now, or null when it can. */
    public function blocker(Ticket $ticket): ?string
    {
        $item = $ticket->orderItem;
        $order = $item->order;

        if ($ticket->status === 'upgraded') {
            return 'Tiket ini sudah pernah di-upgrade.';
        }
        if ($ticket->status !== 'valid' || ! in_array($order->status, [Order::PAID, Order::SENT], true)) {
            return 'Hanya tiket berstatus lunas dan aktif yang dapat di-upgrade.';
        }
        if (! $item->ticketType?->isValidOn(now()->startOfDay())) {
            return 'Tiket tidak berlaku hari ini.';
        }

        return null;
    }

    /**
     * Everything already paid for this seat. An upgraded ticket's own order item only holds the
     * difference, so add up the whole upgrade chain or the next upgrade overcharges.
     */
    public function paidValue(Ticket $ticket): float
    {
        $total = 0.0;

        for ($current = $ticket; $current; $current = $current->upgradedFrom()->with('orderItem')->first()) {
            $total += (float) $current->orderItem->unit_price;
        }

        return round($total, 2);
    }

    /** Higher-priced classes of the same event that are valid today and still have stock. */
    public function targets(Ticket $ticket): Collection
    {
        $item = $ticket->orderItem;
        $today = now()->startOfDay();
        $paid = $this->paidValue($ticket);

        return TicketType::with('product')
            ->where('product_id', $item->ticketType->product_id)
            ->where('status', TicketType::ACTIVE)
            ->where('price', '>', $paid)
            ->orderBy('price')
            ->get()
            ->filter(fn (TicketType $t) => $t->isValidOn($today) && $t->available() > 0)
            ->values();
    }

    /** @return array{order: Order, new: Ticket, old: Ticket, email: string} */
    public function upgrade(User $operator, int $ticketId, int $targetTypeId, string $method, ?float $cashReceived, OtsService $mailer, ?int $quantity = null): array
    {
        $eoId = $operator->ownerEoId();
        abort_unless($eoId, 403);
        $today = now()->startOfDay();

        $result = DB::transaction(function () use ($operator, $eoId, $ticketId, $targetTypeId, $method, $cashReceived, $today, $quantity) {
            // Locking the ticket first makes a double-tap or two gates upgrading it at once impossible.
            $old = Ticket::with('orderItem.order')->whereKey($ticketId)->lockForUpdate()->first();
            if (! $old || $old->orderItem?->order?->eo_id !== $eoId) {
                abort(404);
            }

            $oldItem = $old->orderItem;
            $oldOrder = $oldItem->order;
            if ($reason = $this->blocker($old)) {
                $this->fail($reason);
            }

            // Same lock order (by id) as online checkout and OTS, so no deadlocks.
            $types = TicketType::withTrashed()->with('product')
                ->whereIn('id', array_unique([$oldItem->ticket_type_id, $targetTypeId]))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $oldType = $types[$oldItem->ticket_type_id];
            $target = $types[$targetTypeId] ?? null;

            if (! $target || $target->product_id !== $oldType->product_id || $target->status !== TicketType::ACTIVE) {
                $this->fail('Tiket tujuan tidak tersedia untuk tiket ini.');
            }
            if (! $target->isValidOn($today)) {
                $this->fail('Tiket tujuan tidak berlaku hari ini.');
            }

            $paid = $this->paidValue($old);
            $perPerson = round((float) $target->price - $paid, 2);
            $qty = $quantity ?? $old->quantity; // kosong = seluruh rombongan
            if ($qty < 1 || $qty > $old->quantity) {
                $this->fail('Jumlah orang melebihi isi tiket.');
            }
            $diff = round($perPerson * $qty, 2);
            if ($diff <= 0) {
                $this->fail('Tiket tujuan harus lebih tinggi dari tiket saat ini.');
            }
            if ($target->available() < $qty) {
                $this->fail('Sisa tiket tujuan tidak cukup.');
            }
            if ($method === 'cash' && $cashReceived !== null && $cashReceived < $diff) {
                throw ValidationException::withMessages(['cash_received' => 'Uang diterima kurang dari selisih.']);
            }

            $order = Order::create([
                'order_number' => $this->newNumber(),
                'user_id' => $oldOrder->user_id,
                'eo_id' => $eoId,
                'source' => 'upgrade',
                'sold_by' => $operator->id,
                'buyer_name' => $oldOrder->buyer_name,
                'buyer_email' => $oldOrder->buyer_email,
                'buyer_phone' => $oldOrder->buyer_phone,
                'subtotal' => $diff,
                'admin_fee' => 0,
                'total' => $diff,
                'platform_fee_rate' => (float) User::whereKey($eoId)->value('platform_fee_rate_ots'),
                'status' => Order::SENT,
            ]);

            $item = OrderItem::create([
                'order_id' => $order->id,
                'ticket_type_id' => $target->id,
                'product_name_snapshot' => $oldItem->product_name_snapshot,
                'ticket_type_name_snapshot' => $target->name, // the new ticket reads "VIP", not "Upgrade ..."
                'unit_price' => $perPerson,
                'quantity' => $qty,
                'line_total' => $diff,
            ]);

            $new = Ticket::create([
                'order_item_id' => $item->id,
                'upgraded_from_id' => $old->id,
                'quantity' => $qty,
                'ticket_code' => $order->order_number.'-001-'.Str::upper(Str::random(6)),
                'qr_token' => Str::random(48),
            ]);

            // Old class gets its seat back, new class loses one.
            // Sebagian: tiket lama tetap aktif dengan sisa orang. Semua: tiket lama mati.
            $old->update($qty === $old->quantity ? ['status' => 'upgraded'] : ['quantity' => $old->quantity - $qty]);
            if ($oldType->sold > 0) {
                $oldType->decrement('sold', min($qty, $oldType->sold));
            }
            $target->increment('sold', $qty);

            // Already inside today? The upgraded ticket walks straight into the VIP area.
            $in = TicketCheckin::where('ticket_id', $old->id)->whereDate('checkin_date', $today->toDateString())->first();
            if ($in) {
                TicketCheckin::create([
                    'ticket_id' => $new->id,
                    'checkin_date' => $today->toDateString(),
                    'checked_in_at' => $in->checked_in_at,
                    'checked_in_by' => $in->checked_in_by,
                ]);
                $new->forceFill(['checked_in_at' => $in->checked_in_at, 'checked_in_by' => $in->checked_in_by])->save();
            }

            // Mark the original order once nothing in it is usable any more.
            $stillActive = Ticket::whereHas('orderItem', fn ($q) => $q->where('order_id', $oldOrder->id))->where('status', '!=', 'upgraded')->exists();
            if (! $stillActive) {
                $oldOrder->update(['status' => Order::UPGRADED]);
            }

            Payment::create([
                'order_id' => $order->id,
                'collected_by' => $operator->id,
                'reference_id' => $order->order_number.'-1',
                'provider' => 'ots',
                'amount' => $diff,
                'payment_method' => OtsService::METHODS[$method],
                'status' => Payment::PAID,
                'paid_at' => now(),
                'callback_payload' => $method === 'cash' && $cashReceived !== null
                    ? ['cash_received' => $cashReceived, 'change' => round($cashReceived - $diff, 2)]
                    : null,
            ]);

            AuditLog::record('ticket.upgraded', $new, [
                'from_ticket' => $old->ticket_code, 'from_type' => $oldType->name, 'to_type' => $target->name, 'quantity' => $qty, 'diff' => $diff,
            ]);

            return ['order' => $order, 'new' => $new, 'old' => $old];
        });

        return $result + ['email' => $mailer->sendEmail($result['order'])];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['target' => $message]);
    }

    private function newNumber(): string
    {
        do {
            $number = 'UP-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
