<?php

namespace App\Services;

use App\Events\OrderPaid;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /** Notification fields worth keeping for audit. Buyer details and payment numbers are deliberately not stored. */
    private const KEEP = [
        'trx_id', 'reference_id', 'status', 'status_code', 'status_desc',
        'via', 'channel', 'amount', 'paid_at', 'created_at', 'expired_at', 'fraud_status', 'payment_type',
    ];

    public function __construct(private MidtransService $midtrans)
    {
    }

    /**
     * Create (or reuse) a payment attempt for a pending order.
     *
     * @return array{provider: string, token: ?string, url: ?string}
     */
    public function start(Order $order): array
    {
        $payment = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending() || ! $locked->expires_at || $locked->expires_at->isPast()) {
                throw ValidationException::withMessages(['order' => 'Pesanan ini sudah tidak bisa dibayar.']);
            }

            if ($locked->eo_id && ! User::whereKey($locked->eo_id)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['order' => 'Penjualan event ini sedang dihentikan.']);
            }

            $open = $locked->payments()
                ->whereIn('status', [Payment::PENDING, Payment::PROCESSING])
                ->where('provider', 'midtrans')
                ->latest('id')->first();

            if ($open) {
                if ($open->payment_url || $open->snap_token) {
                    return $open; // same checkout session, no second charge session
                }
                if ($open->created_at->gt(now()->subMinute())) {
                    throw ValidationException::withMessages(['order' => 'Pembayaran sedang disiapkan. Coba lagi sebentar.']);
                }
                $open->update(['status' => Payment::FAILED]); // an earlier attempt died before getting a token/URL
            }

            $reference = $locked->order_number . '-' . ($locked->payments()->count() + 1);

            return Payment::create([
                'order_id' => $locked->id,
                'reference_id' => $reference,
                'midtrans_order_id' => $reference,
                'provider' => 'midtrans',
                'amount' => $locked->total,
                'status' => Payment::PENDING,
                'expires_at' => $locked->expires_at,
            ]);
        });

        if ($payment->snap_token || $payment->payment_url) {
            return $this->checkoutPayload($payment);
        }

        // The HTTP call happens outside the transaction so no row locks are held while waiting on the gateway.
        $order->loadMissing(['items', 'user']);

        try {
            $minutes = max(1, (int) ceil(now()->diffInMinutes($order->expires_at, false)));
            $snap = $this->midtrans->createSnapTransaction($order, $payment, $minutes);
            $payment->update(['snap_token' => $snap['token'], 'payment_url' => $snap['redirect_url'] ?: null]);
        } catch (\Throwable $e) {
            $payment->update(['status' => Payment::FAILED]);
            Log::error('Midtrans payment creation failed', [
                'order' => $order->order_number,
                'payment_id' => $payment->id,
                'reference_id' => $payment->reference_id,
                'midtrans_production' => (bool) config('midtrans.is_production'),
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages(['order' => 'Pembayaran belum bisa dibuat. Coba lagi sebentar lagi.']);
        }

        return $this->checkoutPayload($payment->refresh());
    }

    /** @return array{provider: string, token: ?string, url: ?string} */
    private function checkoutPayload(Payment $payment): array
    {
        return [
            'provider' => $payment->provider,
            'token' => $payment->snap_token,
            'url' => $payment->payment_url,
        ];
    }

    /**
     * Process a Midtrans HTTP notification whose signature_key has already been validated.
     *
     * Returns a short result string. Throws only when Midtrans could not be reached to confirm a
     * "paid" claim, so the controller answers 5xx and Midtrans retries later.
     *
     * With $fromStatusApi the payload already is a Status API response (fetched server-to-server with
     * the Server Key), so it is trusted as is and not fetched a second time.
     */
    public function handleMidtransNotification(array $payload, bool $fromStatusApi = false): string
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $payment = $orderId !== '' ? Payment::where('midtrans_order_id', $orderId)->first() : null;

        // Also covers the "test notification" button in the Midtrans dashboard (answered 200).
        if (! $payment) {
            Log::warning('Midtrans notification for unknown order_id', ['order_id' => $orderId]);

            return 'ignored';
        }

        $claimed = $this->midtransOutcome($payload);

        if ($claimed === 'ignore') {
            Log::info('Midtrans notification ignored', ['order_id' => $orderId, 'status' => $payload['transaction_status'] ?? null]);

            return 'ignored'; // refunds / chargebacks are out of scope
        }

        if ($claimed !== 'paid') {
            return $this->apply($payment->id, $claimed, $this->normaliseMidtrans($payload));
        }

        // A "paid" claim grants tickets, so confirm status and amount with Midtrans itself.
        $tx = $fromStatusApi ? $payload : $this->midtrans->status($orderId);

        if ((string) ($tx['order_id'] ?? '') !== '' && ! hash_equals($orderId, (string) $tx['order_id'])) {
            $this->flagForReview($payment->id, 'Order ID dari Midtrans tidak cocok dengan pembayaran.');

            return 'mismatch';
        }

        $confirmed = $this->midtransOutcome($tx);

        if ($confirmed === 'ignore') {
            return 'ignored';
        }

        if ($confirmed === 'paid') {
            $expected = (int) round((float) $payment->amount);
            $txAmount = is_numeric($tx['gross_amount'] ?? null) ? (int) round((float) $tx['gross_amount']) : null;
            $payloadAmount = is_numeric($payload['gross_amount'] ?? null) ? (int) round((float) $payload['gross_amount']) : null;

            if ($txAmount !== $expected || $payloadAmount !== $expected) {
                Log::warning('Midtrans paid notification did not match order', [
                    'payment_id' => $payment->id,
                    'expected' => $expected,
                    'status_api_amount' => $txAmount,
                    'notification_amount' => $payloadAmount,
                ]);

                $this->flagForReview($payment->id, 'Nominal dari Midtrans tidak cocok dengan pesanan.', [
                    'expected' => $expected,
                    'received' => $tx['gross_amount'] ?? null,
                ]);

                return 'mismatch'; // acknowledged: retrying identical data cannot repair a mismatch
            }
        }

        // The Status API is the source of truth when it disagrees with the notification.
        return $this->apply($payment->id, $confirmed, $this->normaliseMidtrans($tx));
    }

    /**
     * Pull the current status of an open Midtrans payment straight from the Status API and apply it.
     * Safety net for when the HTTP notification did not arrive (stale tunnel/notification URL, downtime...).
     * Same rules as a notification: only Midtrans' own answer for this order_id can mark it paid.
     * Throws when Midtrans cannot be reached.
     */
    public function syncMidtransPayment(Payment $payment): string
    {
        if ($payment->provider !== 'midtrans' || blank($payment->midtrans_order_id)
            || ! in_array($payment->status, [Payment::PENDING, Payment::PROCESSING], true)) {
            return 'skipped';
        }

        $tx = $this->midtrans->status($payment->midtrans_order_id);

        // Unknown to Midtrans yet (404 body): the customer has not picked a payment method.
        if (blank($tx['transaction_status'] ?? null)) {
            return 'not_found';
        }

        return $this->handleMidtransNotification($tx, true);
    }

    // ------------------------------------------------------------------

    private function apply(int $paymentId, string $outcome, array $payload): string
    {
        return DB::transaction(function () use ($paymentId, $outcome, $payload) {
            // Lock order: payment -> order -> ticket types (by id). OrderService::release uses order -> types.
            $payment = Payment::whereKey($paymentId)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            // Business rule 9: a payment is never processed twice. Late "pending/failed" repeats are ignored too.
            // A repeated gateway notification must never revive a refunded payment.
            if ($payment->status === Payment::REFUNDED) {
                return 'duplicate';
            }

            if ($payment->status === Payment::PAID) {
                if ($order->status === Order::PAID) {
                    DB::afterCommit(fn () => event(new OrderPaid($order)));
                }

                return 'duplicate';
            }

            if ($outcome === 'paid') {
                $trx = trim((string) ($payload['trx_id'] ?? ''));
                if ($trx !== '' && Payment::where('transaction_id', $trx)->where('id', '!=', $payment->id)->exists()) {
                    $this->flag($payment, 'Transaction ID sudah digunakan oleh pembayaran lain. Perlu ditinjau.');
                    $payment->save();
                    AuditLog::record('payment.duplicate_transaction_id', $payment, ['transaction_id' => $trx]);
                    return 'duplicate_transaction';
                }
            }

            $this->record($payment, $payload);

            if ($outcome === 'paid') {
                return $this->settle($payment, $order, $payload);
            }

            if (in_array($outcome, ['failed', 'expired'], true)) {
                if (in_array($payment->status, [Payment::PENDING, Payment::PROCESSING], true)) {
                    $payment->status = $outcome === 'expired' ? Payment::EXPIRED : Payment::FAILED;
                }
                $payment->save();

                return $outcome;
            }

            if ($payment->status === Payment::PENDING && (! empty($payload['via']) || ! empty($payload['channel']))) {
                $payment->status = Payment::PROCESSING; // customer picked a method, money not yet received
            }
            $payment->save();

            return 'pending';
        });
    }

    /** Verified money received: turn reservations into sales and mark the order paid. */
    private function settle(Payment $payment, Order $order, array $payload): string
    {
        $items = $order->items()->orderBy('ticket_type_id')->get();
        $types = TicketType::withTrashed()
            ->whereIn('id', $items->pluck('ticket_type_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $payment->status = Payment::PAID;
        $payment->paid_at = $this->paidAt($payload);

        if ($order->status === Order::PAID) {
            // A second attempt for the same order was also paid.
            $this->flag($payment, 'Pembayaran ganda: pesanan sudah lunas lewat transaksi lain. Perlu refund manual.');
            $payment->save();
            AuditLog::record('payment.double_paid', $payment);

            return 'double_paid';
        }

        if ($order->status === Order::PENDING) {
            foreach ($items as $item) {
                $type = $types[$item->ticket_type_id];
                $type->sold += $item->quantity;
                $type->reserved = max(0, $type->reserved - $item->quantity); // reservation becomes a sale
                $type->save();
            }

            $order->update(['status' => Order::PAID]);
            $payment->save();
            AuditLog::record('payment.paid', $payment, ['order' => $order->order_number]);
            DB::afterCommit(fn () => event(new OrderPaid($order)));

            return 'paid';
        }

        if (in_array($order->status, [Order::EXPIRED, Order::CANCELLED], true)) {
            // Late payment policy: honour it if stock is still free, otherwise keep the money
            // flagged for a manual refund. Sold + reserved never exceeds quota either way (rule 13).
            $fits = $items->every(fn ($item) => $types[$item->ticket_type_id]->available() >= $item->quantity);

            if ($fits) {
                foreach ($items as $item) {
                    $type = $types[$item->ticket_type_id];
                    $type->sold += $item->quantity;
                    $type->save();
                }

                $order->update(['status' => Order::PAID]);
                $payment->save();
                AuditLog::record('payment.late_recovered', $payment, ['order' => $order->order_number]);
                DB::afterCommit(fn () => event(new OrderPaid($order)));

                return 'paid_late';
            }

            $this->flag($payment, 'Pembayaran masuk setelah pesanan kedaluwarsa dan stok sudah habis. Perlu refund manual.');
            $payment->save();
            AuditLog::record('payment.late_unfulfillable', $payment, ['order' => $order->order_number]);

            return 'paid_unfulfillable';
        }

        $this->flag($payment, 'Pembayaran masuk untuk pesanan berstatus ' . $order->status . '. Perlu ditinjau.');
        $payment->save();
        AuditLog::record('payment.unexpected_state', $payment, ['order_status' => $order->status]);

        return 'paid_unexpected_state';
    }

    private function record(Payment $payment, array $payload): void
    {
        $payment->callback_payload = Arr::only($payload, self::KEEP);

        $trx = (string) ($payload['trx_id'] ?? '');
        if ($trx !== '' && ! $payment->transaction_id
            && ! Payment::where('transaction_id', $trx)->where('id', '!=', $payment->id)->exists()) {
            $payment->transaction_id = $trx;
        }

        $method = trim(($payload['via'] ?? '') . ' ' . ($payload['channel'] ?? ''));
        if ($method !== '') {
            $payment->payment_method = str_replace(' ', '/', $method);
        }
    }

    private function flag(Payment $payment, string $note): void
    {
        $payment->needs_review = true;
        $payment->review_note = $note;
    }

    private function flagForReview(int $paymentId, string $note, array $context = []): void
    {
        DB::transaction(function () use ($paymentId, $note, $context) {
            $payment = Payment::whereKey($paymentId)->lockForUpdate()->first();
            if (! $payment) {
                return;
            }

            $this->flag($payment, $note);
            $payment->save();
            AuditLog::record('payment.mismatch', $payment, $context);
        });
    }

    private function paidAt(array $payload): Carbon
    {
        try {
            return ! empty($payload['paid_at']) ? Carbon::parse($payload['paid_at']) : now();
        } catch (\Throwable) {
            return now();
        }
    }

    /** transaction_status (+ fraud_status) -> internal outcome. Anything else (refund, chargeback...) is ignored. */
    private function midtransOutcome(array $data): string
    {
        $status = (string) ($data['transaction_status'] ?? '');
        $fraud = $data['fraud_status'] ?? null;

        return match ($status) {
            'settlement' => 'paid',
            'capture' => $fraud === 'accept' ? 'paid' : 'pending', // challenge: wait for manual accept
            'pending', 'authorize' => 'pending',
            'expire' => 'expired',
            'deny', 'cancel', 'failure' => 'failed',
            default => 'ignore',
        };
    }

    /** Map a Midtrans payload onto the neutral keys apply()/record() store. Card and buyer data are not kept. */
    private function normaliseMidtrans(array $d): array
    {
        $channel = data_get($d, 'va_numbers.0.bank')
            ?: ($d['bank'] ?? $d['issuer'] ?? $d['store'] ?? (isset($d['permata_va_number']) ? 'permata' : ''));

        $time = fn (?string $value) => $this->jakartaTime($value);
        $paid = in_array($d['transaction_status'] ?? '', ['settlement', 'capture'], true);

        return [
            'trx_id' => (string) ($d['transaction_id'] ?? ''),
            'reference_id' => (string) ($d['order_id'] ?? ''),
            'status' => (string) ($d['transaction_status'] ?? ''),
            'status_code' => (string) ($d['status_code'] ?? ''),
            'status_desc' => (string) ($d['status_message'] ?? ''),
            'fraud_status' => $d['fraud_status'] ?? null,
            'payment_type' => $d['payment_type'] ?? null,
            'via' => (string) ($d['payment_type'] ?? ''),
            'channel' => (string) $channel,
            'amount' => (string) ($d['gross_amount'] ?? ''),
            'paid_at' => $paid ? $time($d['settlement_time'] ?? $d['transaction_time'] ?? null) : null,
            'created_at' => $time($d['transaction_time'] ?? null),
            'expired_at' => $time($d['expiry_time'] ?? null),
        ];
    }

    /** Midtrans timestamps are "Y-m-d H:i:s" in WIB (UTC+7). */
    private function jakartaTime(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value, 'Asia/Jakarta')->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }

}