<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformFeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sets_online_and_ots_fee_separately(): void
    {
        $make = fn (string $role) => User::create([
            'name' => $role, 'email' => $role.'@fee.test', 'password' => 'password12',
            'role' => $role, 'is_active' => true, 'organization_name' => 'Org',
        ]);
        [$admin, $eo] = [$make(User::ROLE_ADMIN), $make(User::ROLE_EO)];

        $this->actingAs($admin)->get(route('admin.fees.edit'))->assertOk()->assertSee('OTS (%)');
        $this->put(route('admin.fees.update'), ['fees' => [$eo->id => ['online' => 7.5, 'ots' => 3]]])
            ->assertRedirect(route('admin.fees.edit'));
        $this->assertEquals(7.5, $eo->refresh()->platform_fee_rate);
        $this->assertEquals(3, $eo->platform_fee_rate_ots);

        $this->put(route('admin.fees.update'), ['fees' => [$eo->id => ['online' => 101, 'ots' => 3]]])->assertSessionHasErrors();
        $this->actingAs($eo)->get(route('admin.fees.edit'))->assertForbidden();
    }
}
