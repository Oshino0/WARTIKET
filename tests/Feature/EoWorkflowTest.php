<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\TicketCheckin;
use App\Models\TicketType;
use App\Models\User;
use App\Services\EoReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function eo(string $email = 'eo@test.id', float $rate = 10): User
    {
        return User::create([
            'name' => 'EO '.$email, 'email' => $email, 'password' => 'password', 'role' => User::ROLE_EO,
            'is_active' => true, 'organization_name' => 'Org '.$email, 'platform_fee_rate' => $rate, 'platform_fee_rate_ots' => $rate,
        ]);
    }

    private function staff(User $eo): User
    {
        return User::create([
            'name' => 'Staf', 'email' => 'staf-'.$eo->id.'@test.id', 'password' => 'password',
            'role' => User::ROLE_EO_STAFF, 'is_active' => true, 'eo_id' => $eo->id,
        ]);
    }

    /** One event running today with a Reguler (100k, quota 10) and a VIP (250k, quota 5) ticket. */
    private function event(User $eo, string $name = 'Festival'): array
    {
        $category = Category::create(['eo_id' => $eo->id, 'name' => 'Musik '.$name, 'slug' => 'musik-'.str($name)->slug(), 'is_active' => true]);
        $product = Product::create([
            'eo_id' => $eo->id, 'category_id' => $category->id, 'name' => $name, 'slug' => str($name)->slug(),
            'status' => Product::PUBLISHED, 'start_at' => now()->subHour(), 'end_at' => now()->addDay(),
        ]);
        $make = fn (string $n, int $price, int $quota) => TicketType::create([
            'product_id' => $product->id, 'name' => $n, 'price' => $price, 'quota' => $quota,
            'min_per_order' => 1, 'max_per_order' => 10, 'status' => TicketType::ACTIVE,
        ]);

        return [$product, $make('Reguler', 100000, 10), $make('VIP', 250000, 5)];
    }

    private function sell(User $operator, TicketType $type, int $qty = 1, array $extra = [])
    {
        return $this->actingAs($operator)->post(route('eo.ots.store'), $extra + [
            'items' => [$type->id => $qty],
            'buyer_name' => 'Budi',
            'buyer_phone' => '08123456789',
            'payment_method' => 'cash',
            'cash_received' => 500000,
        ]);
    }

    public function test_an_eo_cannot_see_or_edit_another_eos_data(): void
    {
        $a = $this->eo('a@test.id');
        $b = $this->eo('b@test.id');
        [$productB, $regulerB] = $this->event($b, 'Konser B');
        $this->sell($b, $regulerB);
        $orderB = Order::firstOrFail();

        $this->actingAs($a)->get(route('eo.products.edit', $productB))->assertNotFound();
        $this->actingAs($a)->put(route('eo.products.update', $productB), ['name' => 'Dibajak'])->assertNotFound();
        $this->actingAs($a)->get(route('eo.orders.show', $orderB))->assertNotFound();
        $this->actingAs($a)->get(route('eo.orders.index'))->assertOk()->assertDontSee($orderB->order_number);
    }

    public function test_staff_reach_field_tools_but_not_management(): void
    {
        $eo = $this->eo();
        $staff = $this->staff($eo);

        foreach (['eo.products.index', 'eo.orders.index', 'eo.staff.index', 'eo.categories.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertForbidden();
        }
        foreach (['eo.dashboard', 'eo.ots.index', 'eo.scan.index', 'eo.upgrade.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertOk();
        }
    }

    public function test_ots_sale_moves_stock_and_records_order_and_payment(): void
    {
        $eo = $this->eo();
        [, $reguler] = $this->event($eo);

        $this->sell($eo, $reguler, 2)->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('ots', $order->source);
        $this->assertSame($eo->id, $order->eo_id);
        $this->assertEquals(200000, $order->total);
        $this->assertEquals(10, $order->platform_fee_rate);
        $this->assertSame(2, $reguler->fresh()->sold);
        $this->assertCount(1, Ticket::all());
        $this->assertSame(2, Ticket::first()->quantity);
        $this->assertEquals(200000, $order->payments()->firstOrFail()->amount);
        $this->actingAs($eo)->get(route('eo.orders.index'))
            ->assertOk()
            ->assertSeeInOrder(['Reguler', '× 2'], false);
    }

    public function test_ots_receipt_uses_thermal_paper_sizes_and_content_height(): void
    {
        $eo = $this->eo();
        [, $reguler] = $this->event($eo);
        $this->sell($eo, $reguler);

        $this->actingAs($eo)->get(route('eo.ots.receipt', Order::firstOrFail()))
            ->assertOk()
            ->assertSee('id="print-size"', false)
            ->assertSee('value="58mm"', false)
            ->assertSee('value="80mm"', false)
            ->assertDontSee('value="a4"', false)
            ->assertSee('size: ${layout.pageWidth}mm ${pageHeightMm}mm;', false)
            ->assertSee('id="print-tickets"', false);
    }

    public function test_ots_refuses_to_oversell_and_rejects_other_eos_tickets(): void
    {
        $eo = $this->eo('a@test.id');
        $other = $this->eo('b@test.id');
        [, $reguler] = $this->event($eo);
        [, $foreign] = $this->event($other, 'Konser B');

        $this->sell($eo, $reguler, 11)->assertSessionHasErrors('items');
        $this->sell($eo, $foreign, 1)->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, $reguler->fresh()->sold);
    }

    public function test_scan_accepts_once_then_reports_used_and_hides_other_eos_tickets(): void
    {
        $eo = $this->eo('a@test.id');
        $other = $this->eo('b@test.id');
        [, $reguler] = $this->event($eo);
        $this->sell($eo, $reguler);
        $token = Ticket::firstOrFail()->qr_token;

        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $token])
            ->assertOk()->assertJsonPath('result', 'valid');
        $this->actingAs($this->staff($eo))->postJson(route('eo.scan.check'), ['code' => $token])
            ->assertOk()->assertJsonPath('result', 'used');
        $this->actingAs($other)->postJson(route('eo.scan.check'), ['code' => $token])
            ->assertOk()->assertJsonPath('result', 'invalid');
        $this->assertSame(1, TicketCheckin::count());
    }

    public function test_scan_rejects_a_ticket_for_another_day_and_unpaid_orders(): void
    {
        $eo = $this->eo();
        [$product, $reguler] = $this->event($eo);
        $product->update(['is_multi_day' => true, 'end_at' => now()->addDays(2)]);
        $reguler->update(['pass_type' => 'daily', 'valid_date' => now()->addDay()->toDateString()]);

        $this->sell($eo, $reguler);
        $ticket = Ticket::firstOrFail();

        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $ticket->ticket_code])
            ->assertJsonPath('result', 'wrong_day');

        $reguler->update(['pass_type' => 'full', 'valid_date' => null]);
        Order::query()->update(['status' => Order::PENDING]);
        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $ticket->ticket_code])
            ->assertJsonPath('result', 'invalid');
    }

    public function test_full_pass_can_be_used_again_on_the_next_day(): void
    {
        $eo = $this->eo();
        [$product, $reguler] = $this->event($eo);
        $product->update(['is_multi_day' => true, 'end_at' => now()->addDays(2)]);
        $reguler->update(['pass_type' => 'full']);
        $this->sell($eo, $reguler);
        $token = Ticket::firstOrFail()->qr_token;

        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $token])->assertJsonPath('result', 'valid');
        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $token])->assertJsonPath('result', 'used');

        $this->travel(1)->days();
        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $token])->assertJsonPath('result', 'valid');
        $this->assertSame(2, TicketCheckin::count());
    }

    public function test_upgrade_charges_the_difference_swaps_stock_and_inherits_check_in(): void
    {
        $eo = $this->eo();
        [, $reguler, $vip] = $this->event($eo);
        $this->sell($eo, $reguler, 1, ['auto_checkin' => 1]);
        $old = Ticket::firstOrFail();
        $originalOrder = Order::firstOrFail();
        $this->assertSame(1, TicketCheckin::count());

        $this->actingAs($eo)->post(route('eo.upgrade.store', $old), [
            'target_type_id' => $vip->id, 'payment_method' => 'qris',
        ])->assertRedirect();

        $new = Ticket::where('upgraded_from_id', $old->id)->firstOrFail();
        $upgradeOrder = $new->orderItem->order;

        $this->assertSame('upgraded', $old->fresh()->status);
        $this->assertSame(Order::UPGRADED, $originalOrder->fresh()->status);
        $this->assertSame('upgrade', $upgradeOrder->source);
        $this->assertEquals(150000, $upgradeOrder->total);
        $this->assertEquals(150000, $upgradeOrder->payments()->firstOrFail()->amount);
        $this->assertSame(0, $reguler->fresh()->sold, 'the old class gets its seat back');
        $this->assertSame(1, $vip->fresh()->sold);
        $this->assertSame(1, TicketCheckin::where('ticket_id', $new->id)->count(), 'already inside, so the new ticket is too');

        // The retired barcode no longer opens the gate; the new one is already used today.
        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $old->qr_token])->assertJsonPath('result', 'invalid');
        $this->actingAs($eo)->postJson(route('eo.scan.check'), ['code' => $new->qr_token])->assertJsonPath('result', 'used');

        // A second upgrade of the same ticket is refused.
        $this->actingAs($eo)->post(route('eo.upgrade.store', $old), ['target_type_id' => $vip->id, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('target');
        $this->assertSame(1, $vip->fresh()->sold);
    }

    public function test_upgrade_requires_a_higher_priced_class_with_stock(): void
    {
        $eo = $this->eo();
        [, $reguler, $vip] = $this->event($eo);
        $this->sell($eo, $vip);
        $this->sell($eo, $reguler);
        $regTicket = Ticket::orderByDesc('id')->firstOrFail();
        $vipTicket = Ticket::orderBy('id')->firstOrFail();

        // VIP -> Reguler is a downgrade.
        $this->actingAs($eo)->post(route('eo.upgrade.store', $vipTicket), ['target_type_id' => $reguler->id, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('target');

        // VIP sold out.
        $vip->update(['quota' => 1]);
        $this->actingAs($eo)->post(route('eo.upgrade.store', $regTicket), ['target_type_id' => $vip->id, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('target');
        $this->assertSame('valid', $regTicket->fresh()->status);
    }

    public function test_finance_report_uses_each_orders_commission_snapshot_and_counts_upgrades(): void
    {
        $eo = $this->eo('a@test.id', 10);
        [, $reguler, $vip] = $this->event($eo);
        $this->sell($eo, $reguler);
        $this->actingAs($eo)->post(route('eo.upgrade.store', Ticket::firstOrFail()), ['target_type_id' => $vip->id, 'payment_method' => 'cash']);

        $eo->update(['platform_fee_rate' => 50]); // later change must not rewrite history
        $sum = \App\Services\RevenueReport::totals($eo->id);

        $this->assertEquals(250000, $sum['gross'], 'old price + upgrade difference = new price');
        $this->assertEquals(25000, $sum['platform']);
        $this->assertEquals(225000, $sum['net']);
        $this->actingAs($eo)->get(route('eo.dashboard'))->assertOk()->assertSee('Rp 250.000');
    }

    public function test_offline_manifest_and_sync_are_scoped_and_idempotent(): void
    {
        $eo = $this->eo();
        [, $reguler] = $this->event($eo);
        $this->sell($eo, $reguler);
        $token = Ticket::firstOrFail()->qr_token;

        $this->actingAs($eo)->getJson(route('eo.scan.manifest'))
            ->assertOk()->assertJsonCount(1, 'tickets')->assertJsonPath('tickets.0.t', $token)->assertJsonPath('next', null);
        $this->actingAs($this->eo('b@test.id'))->getJson(route('eo.scan.manifest'))->assertJsonCount(0, 'tickets');

        $payload = ['scans' => [['code' => $token, 'scanned_at' => now()->subMinutes(5)->toIso8601String()]]];
        $this->actingAs($eo)->postJson(route('eo.scan.sync'), $payload)->assertOk()->assertJsonPath('results.0.result', 'valid');
        $this->actingAs($eo)->postJson(route('eo.scan.sync'), $payload)->assertOk()->assertJsonPath('results.0.result', 'valid');
        $this->assertSame(1, TicketCheckin::count(), 'a retried sync must not double-count');

        // A different gate that scanned the same ticket offline is reported as a conflict.
        $other = $this->staff($eo);
        $this->actingAs($other)->postJson(route('eo.scan.sync'), ['scans' => [['code' => $token]]])->assertJsonPath('results.0.result', 'used');
    }

    public function test_blocked_eo_cannot_log_in_to_the_workspace(): void
    {
        $eo = $this->eo();
        $eo->update(['is_active' => false]);

        $this->actingAs($eo)->get(route('eo.dashboard'))->assertStatus(403);
    }
}
