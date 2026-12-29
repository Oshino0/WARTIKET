<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a refund that an admin pays back by hand: voids the tickets, returns the stock and
 * removes the order from the organizer's earnings. It does not move any money.
 */
class RefundService
{
    public function refund(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // Same lock order as PaymentService: payments, then order, then ticket types.
            $payments = Payment::where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, [Order::PAID, Order::SENT], true) || $order->source === 'upgrade') {
                $this->fail('Pesanan ini tidak bisa di-refund.');
            }

            // Setelah disetujui, admin bisa sedang mentransfer uang pesanan ini.
            if (Withdrawal::where('status', Withdrawal::APPROVED)
                ->whereHas('payments', fn ($q) => $q->where('order_id', $order->id))->exists()) {
                $this->fail('Pesanan ini ada di withdraw yang sudah disetujui. Tandai sudah ditransfer atau batalkan dulu di menu Withdraw EO.');
            }

            $items = $order->items()->orderBy('ticket_type_id')->get();
            $tickets = Ticket::with('checkins')->whereIn('order_item_id', $items->pluck('id'))->lockForUpdate()->get();

            if ($tickets->contains(fn (Ticket $t) => $t->status !== 'valid' || $t->checkins->isNotEmpty())
                || Ticket::whereIn('upgraded_from_id', $tickets->modelKeys())->exists()) {
                $this->fail('Ada tiket yang sudah dipakai atau di-upgrade. Refund harus ditangani manual.');
            }

            foreach ($items as $item) {
                $type = TicketType::withTrashed()->whereKey($item->ticket_type_id)->lockForUpdate()->firstOrFail();
                $type->sold = max(0, $type->sold - $item->quantity);
                $type->save();
            }

            $tickets->each(fn (Ticket $t) => $t->update(['status' => 'refunded']));
            $payments->where('status', Payment::PAID)->each(fn (Payment $p) => $p->update(['status' => Payment::REFUNDED]));
            $order->update(['status' => Order::REFUNDED]);

            AuditLog::record('order.refunded', $order, ['total' => $order->total]);
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['order' => $message]);
    }
}
