<?php

namespace Tests\Feature;

use App\Mail\GuestOrderTickets;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => self::SERVER_KEY,
            'midtrans.client_key' => 'SB-Mid-client-test',
            'midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
            'midtrans.api_url' => 'https://api.sandbox.midtrans.com',
            'mail.default' => 'resend',
            'services.resend.key' => 're_test_key',
            'mail.from.address' => 'tickets@example.test',
        ]);
        Mail::fake();
    }

    // ---------------------------------------------------------------- Snap token

    public function test_pay_returns_a_snap_token_and_reuses_it_on_the_next_click(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'snap-token-1',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-1',
        ], 201)]);

        $order = $this->placeOrder($this->ticketType());

        $this->postJson(route('checkout.pay', $order->order_number))
            ->assertOk()
            ->assertJson([
                'provider' => 'midtrans',
                'token' => 'snap-token-1',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-1',
            ]);
        $this->postJson(route('checkout.pay', $order->order_number))->assertOk()->assertJson(['token' => 'snap-token-1']);

        $payment = Payment::sole();
        $this->assertSame('midtrans', $payment->provider);
        $this->assertSame($order->order_number . '-1', $payment->midtrans_order_id);
        $this->assertSame('snap-token-1', $payment->snap_token);
        $this->assertSame(Payment::PENDING, $payment->status);

        Http::assertSentCount(1);
        Http::assertSent(function (ClientRequest $request) use ($order): bool {
            $body = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic ' . base64_encode(self::SERVER_KEY . ':'))
                && $body['transaction_details']['order_id'] === $order->order_number . '-1'
                && $body['transaction_details']['gross_amount'] === (int) round((float) $order->total)
                && $body['customer_details']['email'] === 'ayu@example.test'
                && array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $body['item_details'])) === (int) round((float) $order->total);
        });
    }

    public function test_without_javascript_the_customer_is_redirected_to_the_hosted_snap_page(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 't', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/t',
        ], 201)]);

        $order = $this->placeOrder($this->ticketType());

        $this->post(route('checkout.pay', $order->order_number))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/t');
    }

    public function test_a_legacy_payment_attempt_is_not_reused_for_a_new_checkout(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'new-snap-token',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/new-snap-token',
        ], 201)]);

        $order = $this->placeOrder($this->ticketType());
        $legacy = Payment::create([
            'order_id' => $order->id,
            'reference_id' => $order->order_number . '-1',
            'payment_url' => 'https://legacy-gateway.example/checkout',
            'provider' => 'ipaymu',
            'amount' => $order->total,
            'status' => Payment::PENDING,
        ]);

        $this->postJson(route('checkout.pay', $order->order_number))
            ->assertOk()
            ->assertJson([
                'provider' => 'midtrans',
                'token' => 'new-snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/new-snap-token',
            ]);

        $this->assertSame(Payment::PENDING, $legacy->fresh()->status);
        $this->assertSame('https://legacy-gateway.example/checkout', $legacy->fresh()->payment_url);
        $this->assertSame('midtrans', Payment::where('id', '!=', $legacy->id)->sole()->provider);
    }

    public function test_midtrans_error_never_creates_a_paid_order(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Access denied']], 401)]);

        $order = $this->placeOrder($this->ticketType());

        $this->postJson(route('checkout.pay', $order->order_number))->assertStatus(422);

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertSame(Payment::FAILED, Payment::sole()->status);
    }

    public function test_checkout_page_loads_snap_js_with_the_client_key_but_never_the_server_key(): void
    {
        $order = $this->placeOrder($this->ticketType());

        $this->get(route('checkout.confirmation', $order->order_number))
            ->assertOk()
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('data-client-key="SB-Mid-client-test"', false)
            ->assertDontSee(self::SERVER_KEY, false);
    }

    // ---------------------------------------------------------------- Notification

    public function test_notification_with_a_bad_signature_is_rejected_and_changes_nothing(): void
    {
        [$order, $payment] = $this->pendingPayment();

        $this->notify($payment, ['signature_key' => str_repeat('a', 128)])->assertForbidden();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_settlement_pays_the_order_and_is_idempotent(): void
    {
        [$order, $payment, $type] = $this->pendingPayment();
        $this->fakeStatus($payment, 'settlement');

        $this->notify($payment)->assertOk()->assertJson(['result' => 'paid']);
        $this->notify($payment)->assertOk()->assertJson(['result' => 'duplicate']);

        $this->assertSame(Order::SENT, $order->fresh()->status);
        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame('bank_transfer/bca', $payment->fresh()->payment_method);
        $this->assertSame('mt-trx-1', $payment->fresh()->transaction_id);
        $this->assertSame(2, $type->fresh()->sold);
        $this->assertSame(0, $type->fresh()->reserved);
        $this->assertDatabaseCount('tickets', 2);
        Mail::assertSent(GuestOrderTickets::class, 1);
    }

    public function test_capture_with_fraud_accept_is_paid_but_challenge_stays_pending(): void
    {
        [, $accepted] = $this->pendingPayment();
        $this->fakeStatus($accepted, 'capture', ['fraud_status' => 'accept', 'payment_type' => 'credit_card']);
        $this->notify($accepted, ['transaction_status' => 'capture', 'fraud_status' => 'accept', 'payment_type' => 'credit_card'])
            ->assertJson(['result' => 'paid']);

        [$order, $challenged] = $this->pendingPayment();
        $this->notify($challenged, ['transaction_status' => 'capture', 'fraud_status' => 'challenge', 'payment_type' => 'credit_card'])
            ->assertOk()->assertJson(['result' => 'pending']);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertNotSame(Payment::PAID, $challenged->fresh()->status);
    }

    public function test_pending_notification_does_not_pay_and_expire_marks_the_payment_expired(): void
    {
        [$order, $payment, $type] = $this->pendingPayment();

        $this->notify($payment, ['transaction_status' => 'pending'])->assertOk()->assertJson(['result' => 'pending']);
        $this->assertSame(Payment::PROCESSING, $payment->fresh()->status);
        $this->assertSame(Order::PENDING, $order->fresh()->status);

        $this->notify($payment, ['transaction_status' => 'expire'])->assertOk()->assertJson(['result' => 'expired']);
        $this->assertSame(Payment::EXPIRED, $payment->fresh()->status);
        $this->assertSame(0, $type->fresh()->sold);
        Http::assertNothingSent(); // non-paid outcomes never need the Status API
    }

    public function test_cancel_and_deny_map_to_failed(): void
    {
        foreach (['cancel', 'deny'] as $status) {
            [, $payment] = $this->pendingPayment();

            $this->notify($payment, ['transaction_status' => $status])->assertOk()->assertJson(['result' => 'failed']);
            $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        }
    }

    public function test_a_late_pending_or_failed_notification_cannot_downgrade_a_paid_payment(): void
    {
        [$order, $payment] = $this->pendingPayment();
        $this->fakeStatus($payment, 'settlement');
        $this->notify($payment)->assertJson(['result' => 'paid']);

        $this->notify($payment, ['transaction_status' => 'pending'])->assertJson(['result' => 'duplicate']);
        $this->notify($payment, ['transaction_status' => 'expire'])->assertJson(['result' => 'duplicate']);

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame(Order::SENT, $order->fresh()->status);
    }

    public function test_amount_mismatch_with_the_status_api_does_not_pay_the_order(): void
    {
        [$order, $payment, $type] = $this->pendingPayment();
        $this->fakeStatus($payment, 'settlement', ['gross_amount' => '1000.00']);

        $this->notify($payment)->assertOk()->assertJson(['result' => 'mismatch']);

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertTrue($payment->fresh()->needs_review);
        $this->assertSame(0, $type->fresh()->sold);
    }

    public function test_the_status_api_wins_when_it_disagrees_with_the_notification(): void
    {
        [$order, $payment] = $this->pendingPayment();
        $this->fakeStatus($payment, 'pending');

        $this->notify($payment)->assertOk()->assertJson(['result' => 'pending']);

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertNotSame(Payment::PAID, $payment->fresh()->status);
    }

    public function test_unreachable_status_api_makes_the_notification_retryable(): void
    {
        [$order, $payment] = $this->pendingPayment();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([], 500)]);

        $this->notify($payment)->assertStatus(503);

        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_unknown_order_id_is_acknowledged_so_the_dashboard_test_button_passes(): void
    {
        [, $payment] = $this->pendingPayment();
        $payment->midtrans_order_id = 'payment_notif_test_X';

        $this->notify($payment)->assertOk()->assertJson(['result' => 'ignored']);
    }

    public function test_legacy_payment_callback_route_is_not_registered(): void
    {
        $this->assertFalse(Route::has('payment.callback'));
    }

    // ---------------------------------------------------------------- Status API sync (no notification needed)

    public function test_returning_from_the_payment_page_pays_the_order_when_midtrans_says_settled(): void
    {
        [$order, $payment, $type] = $this->pendingPayment();
        $this->fakeStatus($payment, 'settlement');

        $this->get(route('payment.return', ['order' => $order->order_number]))
            ->assertRedirect(route('checkout.confirmation', $order->order_number));

        $this->assertSame(Order::SENT, $order->fresh()->status);
        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame(2, $type->fresh()->sold);
        Mail::assertSent(GuestOrderTickets::class, 1);
    }

    public function test_returning_without_a_payment_keeps_the_order_pending(): void
    {
        [$order, $payment] = $this->pendingPayment();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([
            'status_code' => '404', 'status_message' => "Transaction doesn't exist.",
        ])]);

        $this->get(route('payment.return', ['order' => $order->order_number]))->assertRedirect();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_return_page_survives_midtrans_being_down(): void
    {
        [$order] = $this->pendingPayment();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([], 500)]);

        $this->get(route('payment.return', ['order' => $order->order_number]))->assertRedirect();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_sync_command_settles_open_payments(): void
    {
        [$order, $payment] = $this->pendingPayment();
        $this->fakeStatus($payment, 'settlement');

        $this->artisan('midtrans:sync')->assertSuccessful();

        $this->assertSame(Order::SENT, $order->fresh()->status);
        $this->assertSame(Payment::PAID, $payment->fresh()->status);
    }

    // ---------------------------------------------------------------- helpers

    /** @return array{0: Order, 1: Payment, 2: TicketType} a pending order of 2 x Rp 100.000 with an open Midtrans payment */
    private function pendingPayment(): array
    {
        $type = $this->ticketType();
        $this->post(route('checkout.store'), [
            'buyer_name' => 'Ayu Pembeli',
            'buyer_email' => 'ayu@example.test',
            'buyer_phone' => '+6281234567890',
            'items' => [$type->id => 2],
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $payment = Payment::create([
            'order_id' => $order->id,
            'reference_id' => $order->order_number . '-1',
            'midtrans_order_id' => $order->order_number . '-1',
            'provider' => 'midtrans',
            'snap_token' => 'tok',
            'amount' => $order->total,
            'status' => Payment::PENDING,
        ]);

        return [$order, $payment, $type];
    }

    private function notify(Payment $payment, array $override = [])
    {
        $payload = array_merge([
            'transaction_id' => 'mt-trx-1',
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '123']],
            'transaction_time' => '2026-12-04 10:00:00',
            'settlement_time' => '2026-12-04 10:01:00',
        ], $override);

        $payload['signature_key'] = $override['signature_key']
            ?? hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . self::SERVER_KEY);

        return $this->postJson('/payment/midtrans/notification', $payload);
    }

    private function fakeStatus(Payment $payment, string $status, array $override = []): void
    {
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(array_merge([
            'transaction_id' => 'mt-trx-1',
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '123']],
            'transaction_time' => '2026-12-04 10:00:00',
            'settlement_time' => '2026-12-04 10:01:00',
        ], $override))]);
    }

    private function placeOrder(TicketType $type): Order
    {
        $this->post(route('checkout.store'), [
            'buyer_name' => 'Ayu Pembeli',
            'buyer_email' => 'ayu@example.test',
            'buyer_phone' => '+6281234567890',
            'items' => [$type->id => 1],
        ])->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function ticketType(): TicketType
    {
        $category = Category::firstOrCreate(['slug' => 'konser'], ['name' => 'Konser', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Festival ' . uniqid(),
            'slug' => 'festival-' . uniqid(),
            'status' => Product::PUBLISHED,
        ]);

        return TicketType::create([
            'product_id' => $product->id,
            'name' => 'Reguler',
            'price' => 100000,
            'quota' => 10,
            'min_per_order' => 1,
            'max_per_order' => 10,
            'status' => TicketType::ACTIVE,
        ]);
    }
}
