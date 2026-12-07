<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class HomeStripFlagTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    public function test_home_strip_shows_flagged_products_highest_then_flag_order(): void
    {
        $first = $this->makeProduct(null, ['name' => 'Zebra Jacket', 'is_highest' => 0]);
        $second = $this->makeProduct($first->category, ['name' => 'Alpha Jacket', 'is_highest' => 0]);
        $highest = $this->makeProduct($first->category, ['name' => 'Hidden Highest', 'is_highest' => 1]);
        $this->makeSize($first);
        $this->makeSize($second);
        $this->makeSize($highest);

        $first->update(['show_on_strip' => 1, 'strip_flagged_at' => now()->subMinutes(10)]);
        $second->update(['show_on_strip' => 1, 'strip_flagged_at' => now()->subMinutes(2)]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Zebra Jacket', $html);
        $this->assertStringContainsString('Alpha Jacket', $html);
        $this->assertStringNotContainsString('Hidden Highest', $html);
        $this->assertTrue(strpos($html, 'Zebra Jacket') < strpos($html, 'Alpha Jacket'));

        $second->update(['is_highest' => 1]);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertTrue(strpos($html, 'Alpha Jacket') < strpos($html, 'Zebra Jacket'));
    }

    public function test_admin_can_toggle_strip_flag_and_timestamp(): void
    {
        $admin = Admin::query()->create([
            'username' => 'stripadmin',
            'email' => 'stripadmin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => \App\Support\AdminAccess::roleId(\App\Support\AdminAccess::SUPER),
        ]);
        $product = $this->makeProduct();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.toggleStripStatus', $product->id))
            ->assertRedirect();

        $product->refresh();
        $this->assertTrue((bool) $product->show_on_strip);
        $this->assertNotNull($product->strip_flagged_at);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.toggleStripStatus', $product->id))
            ->assertRedirect();

        $product->refresh();
        $this->assertFalse((bool) $product->show_on_strip);
        $this->assertNull($product->strip_flagged_at);
    }

    public function test_product_toggles_return_json_for_ajax(): void
    {
        $admin = Admin::query()->create([
            'username' => 'ajaxtoggle',
            'email' => 'ajaxtoggle@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => \App\Support\AdminAccess::roleId(\App\Support\AdminAccess::SUPER),
        ]);
        $product = $this->makeProduct(null, ['is_active' => 1, 'is_highest' => 0]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.products.toggleStatus', $product->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'on' => false]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.products.toggleHighestStatus', $product->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'on' => true]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.products.toggleStripStatus', $product->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'on' => true]);
    }
}
