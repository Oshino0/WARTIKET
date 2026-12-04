<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Customer clicks "Bayar sekarang". With JS the page asks for JSON and opens the Midtrans Snap popup;
     * without JS the customer is redirected to the hosted Snap page instead.
     */
    public function pay(Request $request, string $orderNumber, PaymentService $payments)
    {
        $order = $request->user()->orders()->where('order_number', $orderNumber)->firstOrFail();

        return $this->checkoutResponse($request, $order, $payments);
    }

    public function payGuest(Request $request, string $orderNumber, PaymentService $payments)
    {
        abort_unless($request->session()->get('guest_order_number') === $orderNumber, 404);

        $order = Order::query()
            ->whereNull('user_id')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return $this->checkoutResponse($request, $order, $payments);
    }

    /**
     * The gateway sends the customer back here. The URL itself never changes any status; the only thing
     * that can is Midtrans' own answer, either the verified notification or (as a safety net, when the
     * notification has not arrived) the Status API checked server-to-server right here.
     */
    public function returned(Request $request, PaymentService $payments)
    {
        $order = $this->ownOrder($request);
        self::syncOpenPayment($order, $payments);

        if ($order->user_id === null) {
            return redirect()->route('checkout.confirmation', $order->order_number);
        }

        return redirect()->route('orders.show', ['orderNumber' => $order->order_number, 'checking' => 1]);
    }

    public function cancelled(Request $request)
    {
        $order = $this->ownOrder($request);

        if ($order->user_id === null) {
            return redirect()
                ->route('checkout.confirmation', $order->order_number)
                ->with('status', 'Pembayaran belum selesai. Kamu bisa mencoba lagi sebelum batas waktu pesanan.');
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('status', 'Pembayaran belum selesai. Kamu bisa mencoba lagi sebelum batas waktu pesanan.');
    }

    /** Server-to-server HTTP notification from Midtrans (the single source of truth for payment status). */
    public function midtransNotification(Request $request, MidtransService $midtrans, PaymentService $payments)
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || $payload === []) {
            return response()->json(['status' => 'error', 'message' => 'Invalid payload'], 400);
        }

        if (! $midtrans->validSignature($payload)) {
            Log::warning('Midtrans notification rejected: invalid signature', [
                'ip' => $request->ip(),
                'order_id' => $payload['order_id'] ?? null,
                'transaction_status' => $payload['transaction_status'] ?? null,
                'status_code' => $payload['status_code'] ?? null,
                'gross_amount' => $payload['gross_amount'] ?? null,
                'gross_amount_type' => gettype($payload['gross_amount'] ?? null),
                'signature_length' => strlen((string) ($payload['signature_key'] ?? '')),
                'server_key_configured' => filled(config('midtrans.server_key')),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 403);
        }

        Log::info('Midtrans notification received', Arr::only($payload, [
            'order_id', 'transaction_status', 'fraud_status', 'status_code', 'payment_type', 'gross_amount',
        ]));

        try {
            $result = $payments->handleMidtransNotification($payload);
        } catch (\Throwable $e) {
            report($e);

            // 5xx makes Midtrans retry later, which is what we want when we could not verify the payment.
            return response()->json(['status' => 'error', 'message' => 'Temporary error, please retry'], 503);
        }

        return response()->json(['status' => 'success', 'result' => $result]);
    }

    /** Best effort: never let a Midtrans hiccup break the customer's return page. */
    public static function syncOpenPayment(Order $order, PaymentService $payments): void
    {
        $payment = $order->payments()
            ->where('provider', 'midtrans')
            ->whereIn('status', [Payment::PENDING, Payment::PROCESSING])
            ->latest('id')->first();

        if (! $payment) {
            return;
        }

        try {
            $payments->syncMidtransPayment($payment);
        } catch (\Throwable $e) {
            Log::warning('Midtrans status sync failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    private function checkoutResponse(Request $request, Order $order, PaymentService $payments)
    {
        $checkout = $payments->start($order);

        if ($request->expectsJson()) {
            return response()->json([
                'provider' => $checkout['provider'],
                'token' => $checkout['token'],
                'redirect_url' => $checkout['url'],
                'return_url' => route('payment.return', ['order' => $order->order_number]),
                'cancel_url' => route('payment.cancel', ['order' => $order->order_number]),
            ]);
        }

        if (blank($checkout['url'])) {
            return back()->withErrors(['order' => 'Pembayaran belum bisa dibuka. Coba lagi sebentar lagi.']);
        }

        return redirect()->away($checkout['url']);
    }

    private function ownOrder(Request $request)
    {
        $orderNumber = (string) $request->query('order');

        if ($request->session()->get('guest_order_number') === $orderNumber) {
            return Order::query()
                ->whereNull('user_id')
                ->where('order_number', $orderNumber)
                ->firstOrFail();
        }

        abort_unless($request->user(), 404);

        return $request->user()->orders()
            ->where('order_number', $orderNumber)
            ->firstOrFail();
    }
}
