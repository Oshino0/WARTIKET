<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin client for iPaymu API v2 (redirect payment, check transaction) and
 * callback signature validation. Written against https://docs.ipaymu.com
 */
class IpaymuService
{
    /** @return array{session_id: string, url: string} */
    public function createRedirectPayment(Order $order, Payment $payment, int $expiredHours): array
    {
        $order->loadMissing('user');
        $buyerName = $order->buyer_name ?: $order->user?->name;
        $buyerEmail = $order->buyer_email ?: $order->user?->email;
        $buyerPhone = $order->buyer_phone ?: $order->user?->phone;

        if (blank($buyerName) || blank($buyerEmail)) {
            throw new RuntimeException('The order is missing buyer name or email required by iPaymu.');
        }

        $products = $qty = $price = $description = [];

        foreach ($order->items as $item) {
            $products[] = $item->product_name_snapshot . ' - ' . $item->ticket_type_name_snapshot;
            $qty[] = (string) $item->quantity;
            $price[] = (string) (int) round((float) $item->unit_price);
            $description[] = $item->ticket_type_name_snapshot;
        }

        if ((float) $order->admin_fee > 0) {
            $products[] = 'Biaya layanan';
            $qty[] = '1';
            $price[] = (string) (int) round((float) $order->admin_fee);
            $description[] = 'Biaya layanan';
        }

        // Safety net: never send iPaymu a basket that does not add up to the stored order total.
        $basket = 0;
        foreach ($qty as $i => $q) {
            $basket += (int) $q * (int) $price[$i];
        }
        if ($basket !== (int) round((float) $order->total)) {
            throw new RuntimeException("Basket total {$basket} does not match order total {$order->total}. Ticket prices must be whole rupiah.");
        }

        $body = [
            'product' => $products,
            'qty' => $qty,
            'price' => $price,
            'description' => $description,
            'returnUrl' => $this->withOrder(config('ipaymu.return_url') ?: route('payment.return'), $order),
            'notifyUrl' => config('ipaymu.callback_url') ?: route('payment.callback'),
            'cancelUrl' => $this->withOrder(config('ipaymu.cancel_url') ?: route('payment.cancel'), $order),
            'referenceId' => $payment->reference_id,
            'buyerName' => $buyerName,
            'buyerEmail' => $buyerEmail,
            'expired' => $expiredHours,
            'feeDirection' => config('ipaymu.fee_direction', 'MERCHANT'),
        ];

        // Keep an international '+' prefix while stripping spaces, brackets and dashes.
        // iPaymu accepts buyerPhone as a string; converting +62 to 62 is unnecessary
        // and can make the stored contact format inconsistent with the checkout form.
        $rawPhone = trim((string) $buyerPhone);
        $phonePrefix = str_starts_with($rawPhone, '+') ? '+' : '';
        $phoneDigits = preg_replace('/\D+/', '', $rawPhone);

        if ($phoneDigits !== '') {
            $body['buyerPhone'] = $phonePrefix . $phoneDigits;
        }

        $response = $this->post('/api/v2/payment', $body);
        $sessionId = data_get($response, 'Data.SessionID');
        $url = data_get($response, 'Data.Url');

        if ((int) data_get($response, 'Status') !== 200 || blank($sessionId) || blank($url)) {
            throw new RuntimeException('iPaymu rejected the payment request: ' . json_encode(Arr::only($response, ['Status', 'Message'])));
        }

        $urlString = trim((string) $url);
        if (! $this->isValidCheckoutUrl($urlString)) {
            throw new RuntimeException(
                'iPaymu returned an invalid checkout URL: ' . json_encode([
                    'url' => $urlString,
                    'gateway_base_url' => config('ipaymu.base_url'),
                ]),
            );
        }

        return ['session_id' => (string) $sessionId, 'url' => $urlString];
    }

    /**
     * Ask iPaymu directly for a transaction. Used to confirm a callback before granting tickets.
     * Throws on any API failure so the caller can answer 5xx and let iPaymu retry.
     */
    public function checkTransaction(string|int $transactionId): array
    {
        $transactionId = trim((string) $transactionId);
        if ($transactionId === '') {
            throw new RuntimeException('A transaction ID is required to verify an iPaymu payment.');
        }

        $response = $this->post('/api/v2/transaction', ['transactionId' => $transactionId]);

        if ((int) data_get($response, 'Status') !== 200 || ! is_array(data_get($response, 'Data'))) {
            throw new RuntimeException('iPaymu transaction check failed: ' . json_encode(Arr::only($response, ['Status', 'Message'])));
        }

        return $response['Data'];
    }

    /**
     * Callback signature = HMAC-SHA256(json(ksort(payload without signature)), VA).
     * The docs describe type normalisation for form-encoded bodies, so both the payload as
     * received and its normalised form are tried. Either one matching proves the sender knows the VA.
     */
    public function validCallbackSignature(array $payload, ?string $signature): bool
    {
        $signature = strtolower(trim((string) $signature));
        $secret = (string) config('ipaymu.va');

        if (! preg_match('/\A[a-f0-9]{64}\z/i', $signature) || $secret === '') {
            return false;
        }

        unset($payload['signature']);

        foreach ([$payload, $this->normalise($payload)] as $candidate) {
            ksort($candidate);

            try {
                // Default json_encode flags escape forward slashes as required by iPaymu's PHP example.
                $json = json_encode($candidate, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return false;
            }

            $expected = hash_hmac('sha256', $json, $secret);
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------

    private function isValidCheckoutUrl(string $url): bool
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '') {
            return false;
        }

        $allowedHosts = $this->allowedCheckoutHosts();

        return in_array($host, $allowedHosts, true);
    }

    /** @return list<string> */
    private function allowedCheckoutHosts(): array
    {
        $hosts = [];

        $baseUrl = trim((string) config('ipaymu.base_url'));
        if ($baseUrl !== '') {
            $parsedBase = parse_url(str_contains($baseUrl, '://') ? $baseUrl : 'https://' . $baseUrl);
            $baseHost = strtolower((string) ($parsedBase['host'] ?? ''));
            if ($baseHost !== '') {
                $hosts[] = $baseHost;

                if (str_contains($baseHost, 'sandbox')) {
                    $hosts[] = 'sandbox.ipaymu.com';
                    $hosts[] = 'sandbox-payment.ipaymu.com';
                    $hosts[] = 'checkout-sandbox.ipaymu.com';
                } else {
                    $hosts[] = 'my.ipaymu.com';
                    $hosts[] = 'payment.ipaymu.com';
                    $hosts[] = 'checkout.ipaymu.com';
                }
            }
        }

        $extraHosts = config('ipaymu.checkout_hosts', []);
        if (is_array($extraHosts)) {
            foreach ($extraHosts as $extraHost) {
                $clean = strtolower(trim((string) $extraHost));
                if ($clean !== '') {
                    $hosts[] = $clean;
                }
            }
        }

        return array_values(array_unique($hosts));
    }

    private function normalise(array $data): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            if ($key === 'is_escrow') {
                $out[$key] = in_array($value, [true, 'true', '1', 1], true);
            } elseif (in_array($key, ['trx_id', 'status_code', 'transaction_status_code', 'paid_off'], true)) {
                $out[$key] = (int) $value;
            } elseif ($key === 'additional_info') {
                $out[$key] = $value === '[]' ? [] : $value;
            } elseif (is_array($value) || $value === null) {
                $out[$key] = $value;
            } else {
                $out[$key] = (string) $value;
            }
        }

        if (! array_key_exists('additional_info', $out)) {
            $out['additional_info'] = [];
        }

        return $out;
    }

    private function withOrder(string $url, Order $order): string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            throw new RuntimeException('The configured iPaymu return URL is invalid.');
        }

        parse_str($parts['query'] ?? '', $query);
        $query['order'] = $order->order_number;

        $result = '';
        if (isset($parts['scheme'])) {
            $result .= $parts['scheme'] . '://';
        }
        if (isset($parts['user'])) {
            $result .= $parts['user'];
            if (isset($parts['pass'])) {
                $result .= ':' . $parts['pass'];
            }
            $result .= '@';
        }
        $result .= $parts['host'] ?? '';
        if (isset($parts['port'])) {
            $result .= ':' . $parts['port'];
        }
        $result .= $parts['path'] ?? '';
        $result .= '?' . http_build_query($query);
        if (isset($parts['fragment'])) {
            $result .= '#' . $parts['fragment'];
        }

        return $result;
    }

    /** Signed POST. The signature is computed over the exact JSON string that is sent. */
    private function post(string $path, array $body): array
    {
        $va = (string) config('ipaymu.va');
        $apiKey = (string) config('ipaymu.api_key');

        if ($va === '' || $apiKey === '') {
            throw new RuntimeException('iPaymu credentials are not configured (IPAYMU_VA / IPAYMU_API_KEY).');
        }

        $json = json_encode(
            $body,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
        $stringToSign = 'POST:' . $va . ':' . strtolower(hash('sha256', $json)) . ':' . $apiKey;

        $response = Http::withHeaders([
            'va' => $va,
            'signature' => hash_hmac('sha256', $stringToSign, $apiKey),
            'timestamp' => now()->format('YmdHis'),
        ])
            ->acceptJson()
            ->timeout((int) config('ipaymu.timeout', 20))
            ->withBody($json, 'application/json')
            ->post(rtrim((string) config('ipaymu.base_url'), '/') . $path);

        $response->throw();
        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new RuntimeException('iPaymu returned an invalid JSON response.');
        }

        return $decoded;
    }
}
