<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuestIpaymuCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ipaymu.va' => '0000001234',
            'ipaymu.api_key' => 'test-api-key',
            'ipaymu.base_url' => 'https://sandbox.ipaymu.com',
        ]);
    }

    public function test_guest_can_start_and_resume_the_same_ipaymu_checkout(): void
    {
        Http::fake([
            '*/api/v2/payment' => Http::response([
                'Status' => 200,
                'Data' => [
                    'SessionID' => 'session-123',
                    'Url' => 'https://sandbox.ipaymu.com/payment/session-123',
                ],
            ]),
        ]);

        $type = $this->ticketType();
        $this->post(route('checkout.store'), [
            'buyer_name' => 'Ayu Pembeli',
            'buyer_email' => 'ayu@example.test',
            'buyer_phone' => '+6281234567890',
            'items' => [$type->id => 1],
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(Order::PENDING, $order->status);
        $this->assertNotNull($order->expires_at);

        $this->get(route('checkout.confirmation', $order->order_number))
            ->assertOk()
            ->assertSee(route('checkout.pay', $order->order_number), false);

        $this->post(route('checkout.pay', $order->order_number))
            ->assertRedirect('https://sandbox.ipaymu.com/payment/session-123');
        $this->post(route('checkout.pay', $order->order_number))
            ->assertRedirect('https://sandbox.ipaymu.com/payment/session-123');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(Payment::PENDING, Payment::sole()->status);

        Http::assertSent(function (ClientRequest $request) use ($order): bool {
            $stringToSign = 'POST:0000001234:'.strtolower(hash('sha256', $request->body())).':test-api-key';
            $expectedSignature = hash_hmac('sha256', $stringToSign, 'test-api-key');
            $payload = json_decode($request->body(), true);

            return $request->url() === 'https://sandbox.ipaymu.com/api/v2/payment'
                && $request->hasHeader('signature', $expectedSignature)
                && $request->hasHeader('va', '0000001234')
                && $payload['buyerName'] === 'Ayu Pembeli'
                && $payload['buyerEmail'] === 'ayu@example.test'
                && $payload['buyerPhone'] === '+6281234567890'
                && $payload['referenceId'] === $order->order_number.'-1';
        });
        Http::assertSentCount(1);
    }

    public function test_phone_without_digits_is_omitted_from_ipaymu_request(): void
    {
        Http::fake([
            '*/api/v2/payment' => Http::response([
                'Status' => 200,
                'Data' => [
                    'SessionID' => 'session-123',
                    'Url' => 'https://sandbox.ipaymu.com/payment/session-123',
                ],
            ]),
        ]);

        $order = $this->placeOrder($this->ticketType());
        $order->update(['buyer_phone' => '+abc']);

        $this->post(route('checkout.pay', $order->order_number))
            ->assertRedirect('https://sandbox.ipaymu.com/payment/session-123');

        Http::assertSent(function (ClientRequest $request): bool {
            $payload = json_decode($request->body(), true);

            return ! array_key_exists('buyerPhone', $payload);
        });
    }

    public function test_guest_cannot_pay_or_return_to_an_order_not_in_their_session(): void
    {
        Http::fake();
        $type = $this->ticketType();
        $firstOrder = $this->placeOrder($type);
        $secondOrder = $this->placeOrder($type);

        $this->post(route('checkout.pay', $firstOrder->order_number))->assertNotFound();
        $this->get(route('payment.return', ['order' => $firstOrder->order_number]))->assertNotFound();
        $this->get(route('payment.return', ['order' => $secondOrder->order_number]))
            ->assertRedirect(route('checkout.confirmation', $secondOrder->order_number));
        $this->get(route('payment.cancel', ['order' => $secondOrder->order_number]))
            ->assertRedirect(route('checkout.confirmation', $secondOrder->order_number))
            ->assertSessionHas('status');
        Http::assertNothingSent();
    }

    public function test_expired_guest_order_does_not_create_a_payment_attempt(): void
    {
        Http::fake();
        $order = $this->placeOrder($this->ticketType());
        $order->update(['expires_at' => now()->subMinute()]);

        $this->from(route('checkout.confirmation', $order->order_number))
            ->followingRedirects()
            ->post(route('checkout.pay', $order->order_number))
            ->assertOk()
            ->assertSee('Pesanan ini sudah tidak bisa dibayar.');
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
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
        $category = Category::create(['name' => 'Konser', 'slug' => 'konser', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Festival',
            'slug' => 'festival',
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
