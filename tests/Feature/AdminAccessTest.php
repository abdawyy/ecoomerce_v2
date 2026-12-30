<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_operations_account_has_only_the_four_sections(): void
    {
        $account = Admin::query()->where('email', 'shimaaanwar458@gmail.com')->first();

        $this->assertNotNull($account);
        $this->assertSame('shimaaanwar458', $account->username);
        $this->assertSame(AdminAccess::OPERATIONS, $account->role->key);
        $this->assertTrue(str_starts_with($account->password, '$2y$'));
        $this->assertTrue($account->allows('orders'));
        $this->assertTrue($account->allows('messages'));
        $this->assertFalse($account->allows('messages_delete'));
        $this->assertTrue($account->allows('customers'));
        $this->assertTrue($account->allows('products'));
        $this->assertFalse($account->allows('dashboard'));
        $this->assertFalse($account->allows('analytics'));
        $this->assertFalse($account->allows('admins'));
    }

    public function test_operations_admin_can_open_only_orders_messages_customers_and_products(): void
    {
        $admin = $this->operationsAdmin();

        $this->actingAs($admin, 'admin')->get(route('order.list'))->assertOk()->assertSee('Order List')->assertSee('Messages List')->assertSee('Customers')->assertSee('Products')->assertDontSee('Analytics')->assertDontSee('Branding & Media')->assertDontSee('Discount Codes')->assertDontSee('View all Admins');

        $this->actingAs($admin, 'admin')->get(route('admin.contact.list'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('users.list'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.guest.list'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('products.list'))->assertOk();

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('categories.list'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.settings.branding'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.list'))->assertForbidden();
    }

    public function test_operations_admin_lands_on_the_order_list(): void
    {
        $admin = $this->operationsAdmin();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'secret12',
        ])->assertRedirect(route('order.list'));
    }

    public function test_every_admin_route_is_mapped_to_a_section(): void
    {
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            $middleware = $route->middleware();
            if (! in_array('admin', $middleware, true)) {
                continue;
            }

            if ($name === null) {
                $this->assertTrue(
                    collect($middleware)->contains(fn ($item) => $item === 'admin.can' || str_starts_with((string) $item, 'admin.can:')),
                    'An unnamed admin route is missing admin.can'
                );
                continue;
            }

            if (in_array($name, AdminAccess::OPEN_ROUTES, true)) {
                $this->assertNull(AdminAccess::permissionForRoute($name), $name);
                continue;
            }

            $this->assertNotNull(AdminAccess::permissionForRoute($name), $name);
            $this->assertTrue(
                collect($middleware)->contains(fn ($item) => $item === 'admin.can' || str_starts_with((string) $item, 'admin.can:')),
                $name
            );
        }
    }

    public function test_the_last_super_admin_cannot_be_removed(): void
    {
        $admin = $this->superAdmin();
        $operationsId = Role::query()->where('key', AdminAccess::OPERATIONS)->value('id');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.edit', $admin->id), [
                'username' => $admin->username,
                'email' => $admin->email,
                'role_id' => $operationsId,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(AdminAccess::SUPER, $admin->fresh()->role->key);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.delete', $admin->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotNull($admin->fresh());
    }

    protected function operationsAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'ops-admin',
            'email' => 'ops-admin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::OPERATIONS),
        ]);
    }

    protected function superAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'only-super',
            'email' => 'only-super@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);
    }
}
