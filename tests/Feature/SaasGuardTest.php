<?php

namespace Tests\Feature;

use App\Models\{Category, Order, Payment, Product, TicketType, User};
use App\Services\{OrderService, RefundService, WithdrawalService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaasGuardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => $role.'@guard.test', 'password' => 'password12',
            'role' => $role, 'is_active' => true, 'organization_name' => 'Org', 'platform_fee_rate' => 5]);
    }

    private function type(User $eo): TicketType
    {
        $category = Category::create(['name' => 'C', 'slug' => 'c', 'is_active' => true]);
        $product = Product::create(['name' => 'Event Uji', 'slug' => 'event-uji', 'category_id' => $category->id,
            'eo_id' => $eo->id, 'status' => Product::PUBLISHED]);

        return TicketType::create(['product_id' => $product->id, 'name' => 'R', 'price' => 100000, 'quota' => 10,
            'min_per_order' => 1, 'max_per_order' => 5, 'status' => TicketType::ACTIVE]);
    }

    public function test_deactivated_eo_cannot_sell(): void
    {
        $eo = $this->user(User::ROLE_EO);
        $type = $this->type($eo);
        $this->assertSame(1, Product::visible()->count());

        $eo->update(['is_active' => false]);

        $this->assertSame(0, Product::visible()->count());
        $this->get(route('products.show', $type->product_id))->assertNotFound();
        $this->expectException(ValidationException::class);
        app(OrderService::class)->createGuest('Budi', 'budi@guard.test', '08123456789', [$type->id => 1]);
    }

    public function test_withdrawal_cannot_be_approved_after_refund(): void
    {
        [$admin, $eo] = [$this->user(User::ROLE_ADMIN), $this->user(User::ROLE_EO)];
        $type = $this->type($eo);
        $order = Order::create(['order_number' => 'G-1', 'eo_id' => $eo->id, 'source' => 'online', 'buyer_name' => 'B',
            'subtotal' => 100000, 'total' => 100000, 'platform_fee_rate' => 5, 'status' => Order::SENT]);
        $order->items()->create(['ticket_type_id' => $type->id, 'product_name_snapshot' => 'E',
            'ticket_type_name_snapshot' => 'R', 'unit_price' => 100000, 'quantity' => 1, 'line_total' => 100000]);
        Payment::create(['order_id' => $order->id, 'reference_id' => 'G-1-1', 'provider' => 'midtrans', 'amount' => 100000,
            'payment_method' => 'qris', 'status' => Payment::PAID, 'paid_at' => now()]);
        $withdrawal = app(WithdrawalService::class)->request($eo, ['amount' => 90000, 'beneficiary_name' => 'x',
            'beneficiary_account' => '12345', 'beneficiary_bank' => 'bca']);
        app(RefundService::class)->refund($order);

        $this->actingAs($admin)->post(route('admin.withdrawals.approve', $withdrawal))->assertSessionHasErrors('withdrawal');
        $this->assertSame('pending', $withdrawal->refresh()->status);
    }

    public function test_staff_of_deactivated_eo_is_locked_out(): void
    {
        $eo = $this->user(User::ROLE_EO);
        $staff = $this->user(User::ROLE_EO_STAFF);
        $staff->update(['eo_id' => $eo->id]);
        $this->actingAs($staff)->get(route('eo.ots.index'))->assertOk();

        $eo->update(['is_active' => false]);

        $this->get(route('eo.ots.index'))->assertForbidden();
    }

    public function test_approved_withdrawal_blocks_refund_until_cancelled(): void
    {
        [$admin, $eo] = [$this->user(User::ROLE_ADMIN), $this->user(User::ROLE_EO)];
        $type = $this->type($eo);
        $order = Order::create(['order_number' => 'G-2', 'eo_id' => $eo->id, 'source' => 'online', 'buyer_name' => 'B',
            'subtotal' => 100000, 'total' => 100000, 'platform_fee_rate' => 5, 'status' => Order::SENT]);
        $order->items()->create(['ticket_type_id' => $type->id, 'product_name_snapshot' => 'E',
            'ticket_type_name_snapshot' => 'R', 'unit_price' => 100000, 'quantity' => 1, 'line_total' => 100000]);
        Payment::create(['order_id' => $order->id, 'reference_id' => 'G-2-1', 'provider' => 'midtrans', 'amount' => 100000,
            'payment_method' => 'qris', 'status' => Payment::PAID, 'paid_at' => now()]);
        $withdrawal = app(WithdrawalService::class)->request($eo, ['amount' => 90000, 'beneficiary_name' => 'x',
            'beneficiary_account' => '12345', 'beneficiary_bank' => 'bca']);
        $this->actingAs($admin)->post(route('admin.withdrawals.approve', $withdrawal))->assertSessionHasNoErrors();

        try {
            app(RefundService::class)->refund($order);
            $this->fail('Refund seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(Order::SENT, $order->refresh()->status);
        }

        $this->post(route('admin.withdrawals.reject', $withdrawal), ['admin_note' => 'batal'])->assertSessionHasNoErrors();
        app(RefundService::class)->refund($order);
        $this->assertSame(Order::REFUNDED, $order->refresh()->status);
    }

    public function test_unpaid_orders_per_buyer_are_limited(): void
    {
        $type = $this->type($this->user(User::ROLE_EO));
        $buy = fn () => app(OrderService::class)->createGuest('Budi', 'budi@guard.test', '08123456789', [$type->id => 1]);
        $buy(); $buy(); $buy();

        $this->expectException(ValidationException::class);
        $buy();
    }
}
