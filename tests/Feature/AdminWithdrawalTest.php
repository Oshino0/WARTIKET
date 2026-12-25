<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\EoReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_review_a_request_then_mark_manual_transfer_complete(): void
    {
        $admin = $this->user(User::ROLE_ADMIN, 'admin@example.test');
        $withdrawal = $this->withdrawal();

        $this->actingAs($admin)->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('1234567890')
            ->assertSee('Menunggu persetujuan admin');

        $this->actingAs($admin)->post(route('admin.withdrawals.approve', $withdrawal), [
            'admin_note' => 'Data rekening sudah diperiksa',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(Withdrawal::APPROVED, $withdrawal->fresh()->status);
        $this->assertSame($admin->id, $withdrawal->fresh()->reviewed_by);
        $this->assertSame(90000.0, EoReport::paidOut($withdrawal->eo_id));

        $this->actingAs($admin)->post(route('admin.withdrawals.complete', $withdrawal), [
            'admin_note' => 'Transfer bank berhasil',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(Withdrawal::COMPLETED, $withdrawal->fresh()->status);
        $this->assertNotNull($withdrawal->fresh()->paid_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'eo.withdrawal_approved']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'eo.withdrawal_completed']);
    }

    public function test_admin_rejection_releases_reserved_balance(): void
    {
        $admin = $this->user(User::ROLE_ADMIN, 'admin@example.test');
        $withdrawal = $this->withdrawal();

        $this->actingAs($admin)->post(route('admin.withdrawals.reject', $withdrawal), [
            'admin_note' => 'Nomor rekening tidak valid',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(Withdrawal::REJECTED, $withdrawal->fresh()->status);
        $this->assertSame('Nomor rekening tidak valid', $withdrawal->fresh()->admin_note);
        $this->assertSame(0.0, EoReport::paidOut($withdrawal->eo_id));
    }

    public function test_non_admin_cannot_review_withdrawal_requests(): void
    {
        $eo = $this->user(User::ROLE_EO, 'eo@example.test');
        $withdrawal = $this->withdrawal($eo);

        $this->actingAs($eo)->get(route('admin.withdrawals.index'))->assertForbidden();
        $this->actingAs($eo)->post(route('admin.withdrawals.approve', $withdrawal))->assertForbidden();
        $this->assertSame(Withdrawal::PENDING, $withdrawal->fresh()->status);
    }

    public function test_admin_cannot_mark_a_pending_request_complete_without_approval(): void
    {
        $admin = $this->user(User::ROLE_ADMIN, 'admin@example.test');
        $withdrawal = $this->withdrawal();

        $this->actingAs($admin)->post(route('admin.withdrawals.complete', $withdrawal))
            ->assertSessionHasErrors('withdrawal');

        $this->assertSame(Withdrawal::PENDING, $withdrawal->fresh()->status);
        $this->assertNull($withdrawal->fresh()->paid_at);
    }

    private function withdrawal(?User $eo = null): Withdrawal
    {
        $eo ??= $this->user(User::ROLE_EO, 'owner@example.test');
        $order = Order::create([
            'order_number' => 'ORDER-'.$eo->id,
            'user_id' => null,
            'eo_id' => $eo->id,
            'source' => 'online',
            'buyer_name' => 'Pembeli',
            'buyer_email' => 'buyer@example.test',
            'subtotal' => 100000,
            'admin_fee' => 2500,
            'total' => 102500,
            'platform_fee_rate' => 10,
            'status' => Order::SENT,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'reference_id' => $order->order_number.'-1',
            'midtrans_order_id' => $order->order_number.'-1',
            'provider' => 'midtrans',
            'amount' => 102500,
            'status' => Payment::PAID,
            'paid_at' => now(),
        ]);

        $withdrawal = Withdrawal::create([
            'eo_id' => $eo->id,
            'user_id' => $eo->id,
            'beneficiary_name' => 'EO Contoh',
            'beneficiary_account' => '1234567890',
            'beneficiary_bank' => 'bca',
            'amount' => 90000,
            'status' => Withdrawal::PENDING,
        ]);
        $withdrawal->payments()->attach($payment->id);

        return $withdrawal;
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
            'organization_name' => $role === User::ROLE_EO ? 'EO Contoh' : null,
            'platform_fee_rate' => 10,
        ]);
    }
}
