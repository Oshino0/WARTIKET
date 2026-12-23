<?php

namespace Tests\Feature;

use App\Models\EoPayout;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\EoReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EoWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    public function test_eo_can_submit_a_verified_midtrans_payment_withdrawal_for_admin_approval(): void
    {
        $eo = $this->eo();
        $payment = $this->payment($eo);

        $this->actingAs($eo)->post(route('eo.payments.withdraw', $payment), [
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
        ])->assertRedirect()->assertSessionHas('status');

        $withdrawal = Withdrawal::sole();
        $this->assertSame(Withdrawal::PENDING, $withdrawal->status);
        $this->assertSame('90000.00', $withdrawal->amount);
        $this->assertSame('1234567890', $withdrawal->beneficiary_account);
        $this->assertSame(90000.0, EoReport::paidOut($eo->id));
        Http::assertNothingSent();
    }

    public function test_eo_cannot_withdraw_another_eos_payment(): void
    {
        Http::fake();
        $owner = $this->eo('owner@example.test');
        $other = $this->eo('other@example.test');
        $payment = $this->payment($owner);

        $this->actingAs($other)->post(route('eo.payments.withdraw', $payment), [
            'beneficiary_name' => 'EO Lain',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
        ])->assertNotFound();

        $this->assertDatabaseCount('withdrawals', 0);
        Http::assertNothingSent();
    }

    public function test_withdrawal_is_rejected_for_unverified_payments(): void
    {
        Http::fake();
        $eo = $this->eo();
        $payment = $this->payment($eo, ['status' => Payment::PENDING]);

        $this->actingAs($eo)->post(route('eo.payments.withdraw', $payment), [
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
        ])->assertSessionHasErrors('withdrawal');

        $this->assertDatabaseCount('withdrawals', 0);
        Http::assertNothingSent();
    }

    public function test_pending_withdrawal_blocks_a_second_request_for_the_same_payment(): void
    {
        $eo = $this->eo();
        $payment = $this->payment($eo);
        $data = [
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
        ];

        $this->actingAs($eo)->post(route('eo.payments.withdraw', $payment), $data)
            ->assertSessionHas('status');
        $this->assertSame(Withdrawal::PENDING, Withdrawal::sole()->status);

        $this->actingAs($eo)->post(route('eo.payments.withdraw', $payment), $data)
            ->assertSessionHasErrors('withdrawal');
        $this->assertSame(1, Withdrawal::count());
        Http::assertNothingSent();
    }

    public function test_rejected_withdrawal_releases_balance_for_a_new_request(): void
    {
        $eo = $this->eo();
        $payment = $this->payment($eo);
        $rejected = Withdrawal::create([
            'eo_id' => $eo->id,
            'user_id' => $eo->id,
            'payment_id' => $payment->id,
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
            'amount' => 90000,
            'status' => Withdrawal::REJECTED,
            'admin_note' => 'Data rekening tidak valid',
        ]);

        $this->actingAs($eo)->post(route('eo.payments.withdraw', $payment), [
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
        ])->assertSessionHas('status');

        $this->assertSame(Withdrawal::REJECTED, $rejected->fresh()->status);
        $this->assertSame(Withdrawal::PENDING, Withdrawal::latest('id')->firstOrFail()->status);
        $this->assertSame(90000.0, EoReport::paidOut($eo->id));
    }

    public function test_existing_manual_payouts_are_subtracted_before_a_withdrawal_request(): void
    {
        Http::fake();
        $eo = $this->eo();
        $payment = $this->payment($eo);
        EoPayout::create(['eo_id' => $eo->id, 'amount' => 95000, 'paid_at' => now()->toDateString()]);

        $this->actingAs($eo)->post(route('eo.payments.withdraw', $payment), [
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
        ])->assertSessionHasErrors('withdrawal');

        $this->assertDatabaseCount('withdrawals', 0);
        Http::assertNothingSent();
    }

    public function test_eo_payments_dashboard_only_lists_the_authenticated_eos_payments(): void
    {
        $owner = $this->eo('owner@example.test');
        $other = $this->eo('other@example.test');
        $ownPayment = $this->payment($owner);
        $foreignPayment = $this->payment($other, [], 'FOREIGN-ORDER');

        $this->actingAs($owner)->get(route('eo.payments.index'))
            ->assertOk()
            ->assertSee($ownPayment->reference_id)
            ->assertDontSee($foreignPayment->reference_id);
    }

    private function eo(string $email = 'eo@example.test'): User
    {
        return User::create([
            'name' => 'EO',
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_EO,
            'is_active' => true,
            'organization_name' => 'EO Contoh',
            'commission_rate' => 10,
        ]);
    }

    private function payment(User $eo, array $overrides = [], string $orderNumber = 'ORDER-1'): Payment
    {
        $order = Order::create([
            'order_number' => $orderNumber . '-' . $eo->id,
            'user_id' => null,
            'eo_id' => $eo->id,
            'source' => 'online',
            'buyer_name' => 'Pembeli',
            'buyer_email' => 'buyer@example.test',
            'subtotal' => 100000,
            'admin_fee' => 2500,
            'total' => 102500,
            'commission_rate' => 10,
            'status' => Order::SENT,
        ]);

        return Payment::create(array_merge([
            'order_id' => $order->id,
            'reference_id' => $order->order_number . '-1',
            'midtrans_order_id' => $order->order_number . '-1',
            'provider' => 'midtrans',
            'amount' => 102500,
            'status' => Payment::PAID,
            'paid_at' => now(),
        ], $overrides));
    }
}
