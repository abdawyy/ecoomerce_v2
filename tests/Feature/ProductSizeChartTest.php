<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\PublicUpload;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class ProductSizeChartTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    public function test_product_page_shows_only_that_products_chart(): void
    {
        $plain = $this->makeProduct(null, ['name' => 'No Chart']);
        $this->makeSize($plain);

        $this->get(route('product.show', $plain->id))
            ->assertOk()
            ->assertDontSee('data-bs-target="#sizeChartModal"', false)
            ->assertDontSee('id="sizeChartModal"', false);

        $charted = $this->makeProduct(null, [
            'name' => 'Charted Jacket',
            'size_chart_path' => 'guides/jacket-chart.webp',
        ]);
        $this->makeSize($charted);

        $this->get(route('product.show', $charted->id))
            ->assertOk()
            ->assertSee('data-bs-target="#sizeChartModal"', false)
            ->assertSee('storage/guides/jacket-chart.webp', false)
            ->assertSee('id="sizeChartModal"', false);
    }

    public function test_admin_can_save_and_remove_a_product_size_chart(): void
    {
        $admin = Admin::query()->create([
            'username' => 'chart-admin',
            'email' => 'chart-admin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);
        $product = $this->makeProduct();
        $this->makeSize($product, ['size' => 'M', 'quantity' => 2]);
        if (Schema::hasColumn('products', 'sku')) {
            $product->sku = 'TL-CHART-1';
            $product->save();
        }

        $this->actingAs($admin, 'admin')
            ->get(route('products.edit', $product->id))
            ->assertOk()
            ->assertSee('Size guide', false)
            ->assertDontSee('type="checkbox" name="remove_size_chart"', false)
            ->assertSee('stopImmediatePropagation', false)
            ->assertSee('enableProductSubmit', false);

        $this->actingAs($admin, 'admin')
            ->post(route('products.edit', $product->id), $this->productPayload($product, [
                'size_chart' => UploadedFile::fake()->image('chart.jpg', 80, 120),
            ]))
            ->assertRedirect();

        $product->refresh();
        $this->assertNotEmpty($product->size_chart_path);
        $this->assertStringStartsWith('guides/', $product->size_chart_path);
        $this->assertNotNull(app(PublicUpload::class)->locate($product->size_chart_path));

        $stored = $product->size_chart_path;

        $this->actingAs($admin, 'admin')
            ->get(route('products.edit', $product->id))
            ->assertOk()
            ->assertSee('id="remove-size-chart"', false)
            ->assertSee('name="remove_size_chart"', false)
            ->assertSee(__('products.size_guide_remove_undo'), false);

        $this->actingAs($admin, 'admin')
            ->post(route('products.edit', $product->id), $this->productPayload($product, [
                'remove_size_chart' => 1,
            ]))
            ->assertRedirect();

        $this->assertNull($product->fresh()->size_chart_path);
        $this->assertNull(app(PublicUpload::class)->locate($stored));
    }

    public function test_saving_a_product_returns_to_the_same_list_page_and_row(): void
    {
        $admin = Admin::query()->create([
            'username' => 'chart-return',
            'email' => 'chart-return@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);
        $product = $this->makeProduct();
        $this->makeSize($product, ['size' => 'M', 'quantity' => 2]);
        if (Schema::hasColumn('products', 'sku')) {
            $product->sku = 'TL-CHART-2';
            $product->save();
        }

        $list = url('/admin/products/list?page=5');

        $this->actingAs($admin, 'admin')
            ->post(route('products.edit', $product->id), $this->productPayload($product, [
                'return' => $list,
            ]))
            ->assertRedirect($list.'#admin-row-'.$product->id);
    }

    public function test_global_size_guide_admin_page_is_gone(): void
    {
        $this->assertFalse(Route::has('guides.admin.list'));
        $this->assertFalse(Route::has('guides.admin.sizeChart'));
        $this->assertTrue(Route::has('guides.admin.edit'));
    }

    protected function productPayload($product, array $extra = []): array
    {
        $payload = [
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'sale' => $product->sale,
            'category_id' => $product->category_id,
            'type_id' => $product->type_id,
            'color' => $product->color,
            'quantities' => ['M' => 2],
        ];

        if (Schema::hasColumn('products', 'season_id')) {
            $payload['season_id'] = $product->season_id;
        }
        if (Schema::hasColumn('products', 'sku')) {
            $payload['sku'] = $product->sku;
        }

        return array_merge($payload, $extra);
    }
}
