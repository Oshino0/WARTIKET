<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackofficeTabsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attributes = []): User
    {
        return User::create($attributes + [
            'name' => ucfirst($role),
            'email' => $role.'@tabs.test',
            'password' => 'password12',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_rename_and_delete_unused_categories(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $category = Category::create(['name' => 'Old category', 'slug' => 'old-category', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'New category',
                'description' => 'Description',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('new-category', $category->fresh()->slug);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSoftDeleted($category);
        $this->get(route('admin.categories.create'))
            ->assertOk()
            ->assertDontSee('name="image"', false);
    }

    public function test_eo_can_manage_owned_categories_but_platform_categories_are_read_only(): void
    {
        $eo = $this->user(User::ROLE_EO, ['organization_name' => 'Organizer']);
        $platformCategory = Category::create(['name' => 'Platform', 'slug' => 'platform', 'is_active' => true]);
        $ownedCategory = Category::create([
            'eo_id' => $eo->id,
            'name' => 'Owned',
            'slug' => 'owned',
            'is_active' => true,
        ]);

        $this->actingAs($eo)->get(route('eo.categories.index'))
            ->assertOk()
            ->assertSee('Kategori platform · dikelola admin')
            ->assertSee(route('eo.categories.edit', $ownedCategory));

        $this->get(route('eo.categories.edit', $platformCategory))->assertNotFound();
        $this->put(route('eo.categories.update', $platformCategory), [
            'name' => 'Changed',
            'is_active' => 1,
        ])->assertNotFound();
        $this->delete(route('eo.categories.destroy', $platformCategory))->assertNotFound();

        $this->get(route('eo.categories.create'))
            ->assertOk()
            ->assertDontSee('name="image"', false);

        $this->get(route('eo.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Beranda Lapangan');
    }

    public function test_order_and_payment_filters_hide_unsupported_legacy_statuses(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertDontSee('<option value="pending_verification"', false)
            ->assertDontSee('<option value="rejected"', false)
            ->assertDontSee('<option value="refunded"', false)
            ->assertSee('<option value="pending"', false);

        $this->get(route('admin.payments.index'))
            ->assertOk()
            ->assertDontSee('<option value="refunded"', false)
            ->assertSee('<option value="processing"', false);

        $eo = $this->user(User::ROLE_EO, ['organization_name' => 'Organizer']);

        $this->actingAs($eo)->get(route('eo.orders.index'))
            ->assertOk()
            ->assertDontSee('<option value="pending_verification"', false)
            ->assertSee('<option value="pending"', false);

        $this->get(route('eo.payments.index'))
            ->assertOk()
            ->assertDontSee('<option value="refunded"', false)
            ->assertSee('<option value="processing"', false);
    }

    public function test_all_admin_and_eo_menu_pages_render(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        foreach ([
            'admin.dashboard',
            'admin.categories.index',
            'admin.products.index',
            'admin.banners.index',
            'admin.orders.index',
            'admin.payments.index',
            'admin.withdrawals.index',
            'admin.scan.index',
            'admin.accounts.index',
            'admin.eo-accounts.index',
            'admin.email.edit',
            'admin.account.edit',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $eo = $this->user(User::ROLE_EO, ['organization_name' => 'Organizer']);

        foreach ([
            'eo.dashboard',
            'eo.categories.index',
            'eo.products.index',
            'eo.orders.index',
            'eo.payments.index',
            'eo.ots.index',
            'eo.scan.index',
            'eo.upgrade.index',
            'eo.staff.index',
            'eo.account.edit',
        ] as $route) {
            $this->actingAs($eo)->get(route($route))->assertOk();
        }
    }
}
