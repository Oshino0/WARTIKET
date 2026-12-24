<?php

namespace App\Services;

use App\Mail\GuestOrderTickets;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * On-the-spot sales. Stock moves straight from "available" to "sold" inside one transaction
 * that holds the same ticket_types row locks as online checkout, so the two can never oversell.
 */
class OtsService
{
    public const METHODS = ['cash' => 'Tunai', 'qris' => 'QRIS', 'edc' => 'EDC / Transfer'];

    /** @return array{order: Order, email: string} email = sent | failed | none */
    public function sell(User $operator, array $quantities, array $buyer, string $method, bool $autoCheckIn, ?float $cashReceived = null): array
    {
        $eoId = $operator->ownerEoId();
        abort_unless($eoId, 403);

        $quantities = collect($quantities)->map(fn ($q) => (int) $q)->filter(fn ($q) => $q > 0)->mapWithKeys(fn ($q, $id) => [(int) $id => $q])->all();
        if (! $quantities) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu tiket.']);
        }

        $order = DB::transaction(function () use ($operator, $eoId, $quantities, $buyer, $method, $autoCheckIn, $cashReceived) {
            // Same lock order (by id) as online checkout, so concurrent sales cannot deadlock.
            $types = TicketType::with('product')->whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($types->count() !== count($quantities)) {
                $this->fail('Ada tipe tiket yang tidak ditemukan. Muat ulang halaman.');
            }

            $today = now()->startOfDay();
            $lines = [];
            $subtotal = 0.0;

            foreach ($quantities as $id => $qty) {
                /** @var TicketType $type */
                $type = $types[$id];
                $product = $type->product;
                $label = ($product?->name ?? '').' – '.$type->name;

                // A foreign EO's ticket looks exactly like a missing one.
                if (! $product || $product->eo_id !== $eoId) {
                    $this->fail('Ada tipe tiket yang tidak ditemukan. Muat ulang halaman.');
                }
                if (! in_array($product->status, [Product::PUBLISHED, Product::CLOSED], true) || $type->status !== TicketType::ACTIVE) {
                    $this->fail("$label tidak tersedia untuk dijual.");
                }
                if ($product->end_at && $product->end_at->isPast()) {
                    $this->fail("Acara $label sudah berakhir.");
                }
                if ($type->pass_type === TicketType::DAILY && $type->valid_date?->lt($today)) {
                    $this->fail("Tiket $label untuk hari yang sudah lewat tidak dapat dijual.");
                }
                // The manual "sold out" switch only closes the online shop; the gate sells real stock.
                if ($qty > $type->available()) {
                    $this->fail($type->available() > 0 ? "Sisa tiket $label hanya {$type->available()}." : "Tiket $label sudah habis.");
                }

                $unit = round((float) $type->price, 2);
                $lines[] = [$type, $qty, $unit, round($unit * $qty, 2)];
                $subtotal += round($unit * $qty, 2);
            }

            $subtotal = round($subtotal, 2);

            if ($method === 'cash' && $cashReceived !== null && $cashReceived < $subtotal) {
                throw ValidationException::withMessages(['cash_received' => 'Uang diterima kurang dari total.']);
            }

            $order = Order::create([
                'order_number' => $this->newNumber(),
                'user_id' => null,
                'eo_id' => $eoId,
                'source' => 'ots',
                'sold_by' => $operator->id,
                'buyer_name' => $buyer['name'],
                'buyer_email' => $buyer['email'] ?? null,
                'buyer_phone' => $buyer['phone'] ?? null,
                'subtotal' => $subtotal,
                'admin_fee' => 0,
                'total' => $subtotal,
                'commission_rate' => (float) User::whereKey($eoId)->value('commission_rate'),
                'status' => Order::SENT, // tickets are issued on the spot
            ]);

            $sequence = 0;
            $tickets = [];
            foreach ($lines as [$type, $qty, $unit, $lineTotal]) {
                $item = OrderItem::create([
                    'order_id' => $order->id,
                    'ticket_type_id' => $type->id,
                    'product_name_snapshot' => $type->product->name,
                    'ticket_type_name_snapshot' => $type->name,
                    'unit_price' => $unit,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ]);

                $type->increment('sold', $qty);

                for ($i = 0; $i < $qty; $i++) {
                    $sequence++;
                    $tickets[] = [Ticket::create([
                        'order_item_id' => $item->id,
                        'ticket_code' => $order->order_number.'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT).'-'.Str::upper(Str::random(6)),
                        'qr_token' => Str::random(48),
                    ]), $type];
                }
            }

            Payment::create([
                'order_id' => $order->id,
                'collected_by' => $operator->id,
                'reference_id' => $order->order_number.'-1',
                'provider' => 'ots',
                'amount' => $subtotal,
                'payment_method' => self::METHODS[$method],
                'status' => Payment::PAID,
                'paid_at' => now(),
                'callback_payload' => $method === 'cash' && $cashReceived !== null
                    ? ['cash_received' => $cashReceived, 'change' => round($cashReceived - $subtotal, 2)]
                    : null,
            ]);

            if ($autoCheckIn) {
                foreach ($tickets as [$ticket, $type]) {
                    if ($type->isValidOn($today)) {
                        $ticket->checkIn($today, $operator->id);
                    }
                }
            }

            AuditLog::record('order.ots_sold', $order, ['total' => $subtotal, 'method' => $method]);

            return $order;
        });

        return ['order' => $order, 'email' => $this->sendEmail($order)];
    }

    /** Best effort: a failing mail server must never undo a sale that already took cash. */
    public function sendEmail(Order $order): string
    {
        if (blank($order->buyer_email)) {
            return 'none';
        }

        try {
            $order->load(['items.tickets', 'items.ticketType.product']);
            Mail::to($order->buyer_email)->send(new GuestOrderTickets($order));

            return 'sent';
        } catch (Throwable $e) {
            report($e);

            return 'failed';
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['items' => $message]);
    }

    private function newNumber(): string
    {
        do {
            $number = 'OT-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
