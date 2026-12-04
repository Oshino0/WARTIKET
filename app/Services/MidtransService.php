<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Thin client for Midtrans Snap (create transaction), the Status API and notification
 * signature validation. https://docs.midtrans.com
 */
class MidtransService
{
    /** @return array{token: string, redirect_url: string} */
    public function createSnapTransaction(Order $order, Payment $payment, int $expiryMinutes): array
    {
        $order->loadMissing(['items', 'user']);
        $name = $order->buyer_name ?: $order->user?->name;
        $email = $order->buyer_email ?: $order->user?->email;
        $phone = $order->buyer_phone ?: $order->user?->phone;

        if (blank($name) || blank($email)) {
            throw new RuntimeException('The order is missing buyer name or email.');
        }

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'id' => 'TT-' . $item->ticket_type_id,
                'name' => Str::limit($item->product_name_snapshot . ' - ' . $item->ticket_type_name_snapshot, 50, ''),
                'price' => (int) round((float) $item->unit_price),
                'quantity' => (int) $item->quantity,
            ];
        }

        if ((float) $order->admin_fee > 0) {
            $items[] = ['id' => 'FEE', 'name' => 'Biaya layanan', 'price' => (int) round((float) $order->admin_fee), 'quantity' => 1];
        }

        // Midtrans rejects (400) a basket that does not add up to gross_amount, so fail early and clearly.
        $grossAmount = (int) round((float) $payment->amount);
        $basket = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $items));
        if ($basket !== $grossAmount) {
            throw new RuntimeException("Basket total {$basket} does not match payment amount {$grossAmount}. Ticket prices must be whole rupiah.");
        }

        $customer = [
            'first_name' => Str::limit((string) $name, 255, ''),
            'email' => (string) $email,
        ];
        $digits = preg_replace('/[^\d+]/', '', (string) $phone);
        if ($digits !== '' && strlen($digits) <= 19) {
            $customer['phone'] = $digits;
        }

        $returnUrl = route('payment.return', ['order' => $order->order_number]);

        $body = [
            'transaction_details' => [
                'order_id' => $payment->midtrans_order_id,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $items,
            'customer_details' => $customer,
            'expiry' => ['unit' => 'minutes', 'duration' => max(1, $expiryMinutes)],
            'callbacks' => ['finish' => $returnUrl],
        ];

        $response = $this->request('post', (string) config('midtrans.snap_url'), $body);

        $token = data_get($response, 'token');
        if (blank($token)) {
            throw new RuntimeException('Midtrans did not return a Snap token: ' . json_encode(Arr::only($response, ['error_messages', 'status_message'])));
        }

        return ['token' => (string) $token, 'redirect_url' => (string) data_get($response, 'redirect_url', '')];
    }

    /** Ask Midtrans directly for a transaction. Used to confirm a notification before granting tickets. */
    public function status(string $orderId): array
    {
        $orderId = trim($orderId);
        if ($orderId === '') {
            throw new RuntimeException('An order ID is required to check a Midtrans transaction.');
        }

        return $this->request('get', rtrim((string) config('midtrans.api_url'), '/') . '/v2/' . rawurlencode($orderId) . '/status');
    }

    /** signature_key = SHA512(order_id + status_code + gross_amount + ServerKey), compared in constant time. */
    public function validSignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');
        $signature = strtolower(trim((string) ($payload['signature_key'] ?? '')));

        if ($serverKey === '' || ! preg_match('/\A[a-f0-9]{128}\z/', $signature)) {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                return false;
            }
        }

        $expected = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $serverKey);

        return hash_equals($expected, $signature);
    }

    // ------------------------------------------------------------------

    private function request(string $method, string $url, ?array $body = null): array
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans credentials are not configured (MIDTRANS_SERVER_KEY).');
        }

        $client = Http::withBasicAuth($serverKey, '') // Basic base64("ServerKey:")
            ->acceptJson()
            ->timeout((int) config('midtrans.timeout', 20));

        $response = $method === 'post'
            ? $client->asJson()->post($url, $body)
            : $client->get($url);

        $response->throw();
        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new RuntimeException('Midtrans returned an invalid JSON response.');
        }

        return $decoded;
    }
}
