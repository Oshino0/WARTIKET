<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatementPageTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => $role, 'email' => $role.'@statement.test', 'password' => 'password12',
            'role' => $role, 'is_active' => true, 'organization_name' => 'Org',
        ]);
    }

    private function order(User $eo, string $number, string $paymentStatus): void
    {
        $order = Order::create([
            'order_number' => $number, 'eo_id' => $eo->id, 'source' => 'online', 'platform_fee_rate' => 5,
            'buyer_name' => 'Buyer', 'buyer_email' => 'buyer@statement.test',
            'subtotal' => 50000, 'admin_fee' => 2500, 'total' => 52500,
            'status' => $paymentStatus === Payment::PAID ? Order::PAID : Order::EXPIRED,
        ]);
        Payment::create([
            'order_id' => $order->id, 'reference_id' => $number.'-1', 'provider' => 'midtrans', 'amount' => 52500,
            'payment_method' => 'bank_transfer/bca', 'status' => $paymentStatus,
            'paid_at' => $paymentStatus === Payment::PAID ? now() : null,
        ]);
    }

    public function test_statement_lists_only_paid_payments_and_orders_respect_row_limit(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $eo = $this->user(User::ROLE_EO);
        $this->order($eo, 'PAID-ONE', Payment::PAID);
        $this->order($eo, 'EXPIRED-ONE', Payment::EXPIRED);
        for ($i = 0; $i < 10; $i++) {
            $this->order($eo, 'EXTRA-'.$i, Payment::EXPIRED);
        }

        foreach ([[$admin, 'admin'], [$eo, 'eo']] as [$user, $prefix]) {
            $this->actingAs($user)->get(route($prefix.'.payments.index'))
                ->assertOk()->assertSee('PAID-ONE')->assertDontSee('EXPIRED-ONE')->assertSee('Bank Transfer')->assertDontSee('(BCA)');
        }

        $this->actingAs($admin)->get(route('admin.orders.index', ['per_page' => 10]))
            ->assertOk()->assertSee('EXTRA-9')->assertDontSee('PAID-ONE');
        $this->actingAs($eo)->get(route('eo.payments.index', ['tab' => 'withdrawals']))->assertOk();

        // Admin dan EO punya Bersih; Withdraw hanya untuk EO.
        foreach (['orders', 'payments'] as $page) {
            $this->actingAs($admin)->get(route("admin.$page.index"))->assertSee('>Bersih</th>', false)->assertDontSee('>Withdraw</th>', false);
            $this->actingAs($eo)->get(route("eo.$page.index"))->assertSee('>Bersih</th>', false);
        }
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('14 hari terakhir');
        $this->actingAs($eo)->get(route('eo.dashboard'))->assertOk()->assertSee('14 hari terakhir');

        // Fee 2.500 + 5% x 50.000 = 5.000; Midtrans VA 4.440. Midtrans ditanggung EO, admin bersih = 5.000.
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertSee('+Rp 5.000')->assertSee('Midtrans ditanggung EO');
        $this->actingAs($eo)->get(route('eo.payments.index'))->assertSee('+Rp 43.060')->assertSee('−Rp 6.940');
        $this->actingAs($admin)->get(route('admin.orders.export'))->assertOk();
        $this->assertStringContainsString('52500;5000;0;5000;5000', $this->get(route('admin.payments.export'))->streamedContent());
        $this->assertStringContainsString('50000;-2500;-4440;-6940;43060', $this->actingAs($eo)->get(route('eo.orders.export'))->streamedContent());

        // Search Order ID Midtrans, filter, dan ekspor.
        foreach ([[$admin, 'admin'], [$eo, 'eo']] as [$user, $prefix]) {
            $this->actingAs($user);
            foreach (['payments', 'orders'] as $page) {
                $this->get(route("$prefix.$page.index", ['q' => 'PAID-ONE-1']))->assertOk()->assertSee('PAID-ONE')->assertDontSee('EXTRA-1');
            }
            $this->get(route("$prefix.payments.index", ['channel' => 'qris']))->assertOk()->assertDontSee('PAID-ONE');
            $this->get(route("$prefix.payments.index", ['from' => now()->addDay()->toDateString()]))->assertOk()->assertDontSee('PAID-ONE');

            $csv = $this->get(route("$prefix.payments.export"))->assertOk()->streamedContent();
            $this->assertStringContainsString('PAID-ONE', $csv);
            $this->assertStringNotContainsString('EXTRA-', $csv);
            $this->get(route("$prefix.payments.export", ['tab' => 'withdrawals']))->assertOk();
            $this->assertStringContainsString('PAID-ONE', $this->get(route("$prefix.orders.export", ['q' => 'PAID-ONE']))->streamedContent());
        }
    }
}
