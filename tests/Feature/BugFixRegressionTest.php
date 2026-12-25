<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BugFixRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email, array $extra = []): User
    {
        return User::create($extra + ['name' => $email, 'email' => $email, 'password' => 'password12', 'role' => $role, 'is_active' => true]);
    }

    /** @return array{User, TicketType, TicketType, TicketType} */
    private function event(): array
    {
        $eo = $this->user(User::ROLE_EO, 'eo@test.id', ['organization_name' => 'Org']);
        $category = Category::create(['eo_id' => $eo->id, 'name' => 'Musik', 'slug' => 'musik', 'is_active' => true]);
        $product = Product::create([
            'eo_id' => $eo->id, 'category_id' => $category->id, 'name' => 'Fest', 'slug' => 'fest',
            'status' => Product::PUBLISHED, 'start_at' => now()->subHour(), 'end_at' => now()->addDay(),
        ]);
        $make = fn (string $name, int $price) => TicketType::create([
            'product_id' => $product->id, 'name' => $name, 'price' => $price, 'quota' => 10,
            'min_per_order' => 1, 'max_per_order' => 10, 'status' => TicketType::ACTIVE,
        ]);

        return [$eo, $make('Reguler', 100000), $make('Silver', 150000), $make('VIP', 300000)];
    }

    public function test_a_second_upgrade_only_charges_the_remaining_difference(): void
    {
        [$eo, $reguler, $silver, $vip] = $this->event();
        $this->actingAs($eo)->post(route('eo.ots.store'), [
            'items' => [$reguler->id => 1], 'buyer_name' => 'Budi', 'buyer_phone' => '0812345678', 'payment_method' => 'qris',
        ]);
        $this->post(route('eo.upgrade.store', Ticket::firstOrFail()), ['target_type_id' => $silver->id, 'payment_method' => 'qris']);
        $second = Ticket::latest('id')->firstOrFail();

        $this->get(route('eo.upgrade.show', $second))->assertOk()->assertDontSee('name="target_type_id" value="'.$reguler->id.'"', false);
        $this->post(route('eo.upgrade.store', $second), ['target_type_id' => $vip->id, 'payment_method' => 'qris']);

        $this->assertEquals(150000, Order::latest('id')->firstOrFail()->total);
    }

    public function test_group_ticket_scans_once_and_can_be_partly_upgraded(): void
    {
        [$eo, $reguler, $silver] = $this->event();
        $this->actingAs($eo)->post(route('eo.ots.store'), [
            'items' => [$reguler->id => 5], 'buyer_name' => 'Budi', 'buyer_phone' => '0812345678', 'payment_method' => 'qris',
        ]);
        $old = Ticket::sole();

        $this->post(route('eo.upgrade.store', $old), ['target_type_id' => $silver->id, 'payment_method' => 'qris', 'quantity' => 2]);
        $new = Ticket::latest('id')->firstOrFail();

        $this->assertSame([3, 'valid'], [$old->fresh()->quantity, $old->fresh()->status]);
        $this->assertSame(2, $new->quantity);
        $this->assertSame(3, $reguler->fresh()->sold);
        $this->assertSame(2, $silver->fresh()->sold);
        $this->assertEquals(2 * ($silver->price - $reguler->price), $new->orderItem->order->total);

        $this->postJson(route('eo.scan.check'), ['code' => $old->qr_token])
            ->assertJsonPath('result', 'valid')->assertJsonPath('ticket.quantity', 3);
        $this->postJson(route('eo.scan.check'), ['code' => $old->qr_token])->assertJsonPath('result', 'used');
    }

    public function test_saving_an_active_eo_does_not_revive_disabled_staff(): void
    {
        [$eo] = $this->event();
        $staff = $this->user(User::ROLE_EO_STAFF, 'staf@test.id', ['eo_id' => $eo->id, 'is_active' => false]);
        $admin = $this->user(User::ROLE_ADMIN, 'admin@test.id');

        $this->actingAs($admin)->put(route('admin.eo-accounts.update', $eo), [
            'name' => 'EO', 'organization_name' => 'Org', 'email' => $eo->email, 'platform_fee_rate' => 5, 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($staff->fresh()->is_active);
    }

    public function test_admin_can_deliver_a_paid_order_whose_email_never_went_out(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);
        [, $reguler] = $this->event();
        $order = app(OrderService::class)->createGuest('Budi', 'budi@test.id', '0812345678', [$reguler->id => 2]);
        $order->update(['status' => Order::PAID]);
        $admin = $this->user(User::ROLE_ADMIN, 'admin@test.id');

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertSee('Kirim e-tiket');
        $this->post(route('admin.orders.resend', $order))->assertSessionHasNoErrors();

        $this->assertSame(Order::SENT, $order->fresh()->status);
        $this->assertSame(1, Ticket::count());
        $this->assertSame(2, Ticket::first()->quantity);
    }

    public function test_one_broken_order_does_not_block_other_orders_from_expiring(): void
    {
        [, $reguler, $silver] = $this->event();
        $orders = app(OrderService::class);
        $broken = $orders->createGuest('Ani', 'ani@test.id', '0812345678', [$reguler->id => 1]);
        $healthy = $orders->createGuest('Budi', 'budi@test.id', '0812345678', [$silver->id => 1]);
        $reguler->update(['reserved' => 0]);
        Order::query()->update(['expires_at' => now()->subMinute()]);

        $this->assertSame(1, $orders->expireDue());
        $this->assertSame(Order::PENDING, $broken->fresh()->status);
        $this->assertSame(Order::EXPIRED, $healthy->fresh()->status);
    }
}
