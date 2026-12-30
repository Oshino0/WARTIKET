<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\RevenueReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueBreakdownTest extends TestCase
{
    use RefreshDatabase;

    private function sale(?User $eo, string $source, float $subtotal, float $fee, float $service, float $midtrans): void
    {
        $order = Order::create([
            'order_number' => 'T-'.uniqid(), 'eo_id' => $eo?->id, 'source' => $source, 'platform_fee_rate' => $fee,
            'subtotal' => $subtotal, 'admin_fee' => $service, 'total' => $subtotal + $service, 'status' => Order::PAID,
        ]);
        Payment::create([
            'order_id' => $order->id, 'reference_id' => $order->order_number.'-1', 'status' => Payment::PAID, 'paid_at' => now(),
            'provider' => $source === 'online' ? 'midtrans' : 'ots', 'amount' => $subtotal + $service,
            'payment_method' => 'qris', 'midtrans_fee' => $midtrans,
        ]);
    }

    public function test_fee_breakdown_and_totals_match_between_dashboard_and_payments(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $eo = User::factory()->create(['role' => User::ROLE_EO, 'is_active' => true, 'organization_name' => 'Org']);
        $this->sale($eo, 'online', 50000, 5, 2500, 1000);
        $this->sale($eo, 'ots', 100000, 5, 0, 0);
        $this->sale(null, 'online', 200000, 0, 2500, 3000);

        $a = RevenueReport::totals(null);
        $this->assertEquals([2500, 5000, 5000, 12500], [$a['fee_online'], $a['fee_ots'], $a['fee_service'], $a['platform']]);
        $this->assertEquals(355000, $a['gross']);
        $this->assertEquals(209500, $a['platform_net']); // 12.500 + tiket platform 200.000 - Midtrans 3.000

        $e = RevenueReport::totals($eo->id);
        $this->assertEquals(150000, $e['gross']);
        $this->assertEquals(141500, $e['net']); // 150.000 - 2.500 - 5.000 - 1.000

        $today = ['from' => today()->toDateString(), 'to' => today()->toDateString()];
        $this->assertEquals($a['gross'], RevenueReport::totals(null, $today['from'], $today['to'])['gross']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('Bagian EO')->assertDontSee('Sudah diwithdraw');
        $s = $this->get(route('admin.payments.index'))->assertOk()->viewData('summary');
        $this->assertEquals([355000, 5000, 209500], [$s['amount'], $s['platform_ots'], $s['net']]);

        $s = $this->actingAs($eo)->get(route('eo.payments.index'))->assertOk()->viewData('summary');
        $this->assertEquals([150000, 141500], [$s['amount'], $s['net']]);
        $this->get(route('eo.dashboard'))->assertOk()->assertDontSee('Fee platform OTS</dt>', false);
    }

    public function test_admin_can_change_the_service_fee(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $this->actingAs($admin)->put(route('admin.fees.update'), ['admin_fee' => 3000])->assertSessionHasNoErrors();

        $this->assertSame('3000', (string) Setting::get('admin_fee'));
        $this->get(route('admin.fees.edit'))->assertOk()->assertSee('Biaya layanan');
    }
}
