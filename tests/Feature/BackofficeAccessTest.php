<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackofficeAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?string $email = null, array $extra = []): User
    {
        return User::create($extra + [
            'name' => ucfirst($role), 'email' => $email ?? $role.'@test.id', 'password' => 'password12',
            'role' => $role, 'is_active' => true,
        ]);
    }

    public function test_admin_eo_and_staff_all_sign_in_through_the_admin_portal(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $eo = $this->user(User::ROLE_EO, null, ['organization_name' => 'Org']);
        $staff = $this->user(User::ROLE_EO_STAFF, null, ['eo_id' => $eo->id]);

        foreach ([[$admin, 'admin.dashboard'], [$eo, 'eo.dashboard'], [$staff, 'eo.dashboard']] as [$user, $route]) {
            $this->post(route('admin.authenticate'), ['email' => $user->email, 'password' => 'password12'])
                ->assertRedirect(route($route));
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'))->assertRedirect(route('admin.login'));
        }
    }

    public function test_officer_signs_in_to_the_ticket_scanner(): void
    {
        $officer = $this->user(User::ROLE_OFFICER);

        $this->post(route('admin.authenticate'), ['email' => $officer->email, 'password' => 'password12'])
            ->assertRedirect(route('officer.scan.index'));

        $this->get(route('officer.scan.index'))
            ->assertOk()
            ->assertSee('Scan Barcode');

        $this->get(route('officer.scan.manifest'))
            ->assertOk()
            ->assertJsonStructure(['today', 'tickets', 'next']);

        $this->postJson(route('officer.scan.check'), ['code' => 'unknown-ticket'])
            ->assertOk()
            ->assertJsonPath('result', 'invalid');
    }

    public function test_signed_in_customers_can_reach_orders_and_profile(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);

        $this->actingAs($customer)->get(route('home'))
            ->assertOk()
            ->assertSee(route('orders.index'))
            ->assertSee(route('profile.edit'))
            ->assertSee('Keluar');
    }

    public function test_customer_login_page_refuses_back_office_accounts(): void
    {
        $eo = $this->user(User::ROLE_EO, null, ['organization_name' => 'Org']);

        $this->post('/login', ['email' => $eo->email, 'password' => 'password12'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_admin_portal_from_every_back_office_area(): void
    {
        $this->get(route('eo.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('eo.account.edit'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.accounts.index'))->assertRedirect(route('admin.login'));
    }

    public function test_changing_email_or_password_needs_the_current_password(): void
    {
        $eo = $this->user(User::ROLE_EO, null, ['organization_name' => 'Org']);
        $base = ['name' => 'EO Baru', 'phone' => '0811', 'email' => $eo->email];

        $this->actingAs($eo)->put(route('eo.account.update'), array_merge($base, ['email' => 'baru@test.id']))
            ->assertSessionHasErrors('current_password');
        $this->actingAs($eo)->put(route('eo.account.update'), array_merge($base, ['email' => 'baru@test.id', 'current_password' => 'salah']))
            ->assertSessionHasErrors('current_password');
        $this->assertSame('eo@test.id', $eo->fresh()->email);

        $this->actingAs($eo)->put(route('eo.account.update'), [
            ...$base, 'email' => 'baru@test.id', 'current_password' => 'password12',
            'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1',
        ])->assertSessionHasNoErrors();

        $fresh = $eo->fresh();
        $this->assertSame('baru@test.id', $fresh->email);
        $this->assertTrue(\Hash::check('rahasia-baru-1', $fresh->password));

        // Name and phone alone need no password.
        $this->actingAs($fresh)->put(route('eo.account.update'), ['name' => 'Nama Lain', 'phone' => '0822', 'email' => 'baru@test.id'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Nama Lain', $fresh->fresh()->name);
    }

    public function test_admin_can_add_accounts_but_cannot_lock_the_platform_out(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'name' => 'Admin Dua', 'email' => 'dua@test.id', 'role' => 'admin', 'password' => 'password12', 'is_active' => 1,
        ])->assertRedirect(route('admin.accounts.index'));
        $second = User::where('email', 'dua@test.id')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $second->role);

        // Own role and status are pinned.
        $this->actingAs($admin)->put(route('admin.accounts.update', $admin), [
            'name' => 'Admin', 'email' => $admin->email, 'role' => 'officer', 'is_active' => 0,
        ]);
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);

        // Another admin may deactivate this one, because an active admin remains.
        $this->actingAs($second)->put(route('admin.accounts.update', $admin), [
            'name' => 'Admin', 'email' => $admin->email, 'role' => 'admin', 'is_active' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()->is_active);

        $this->actingAs($this->user(User::ROLE_CUSTOMER))->get(route('admin.accounts.index'))->assertForbidden();
    }

    public function test_only_super_admin_manages_accounts_and_eo_cannot_open_the_admin_panel(): void
    {
        $eo = $this->user(User::ROLE_EO, null, ['organization_name' => 'Org']);

        $this->actingAs($eo)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($eo)->get(route('admin.account.edit'))->assertForbidden();
        $this->actingAs($eo)->get(route('eo.account.edit'))->assertOk()->assertSee('Akun saya');
    }
}
