<?php

namespace Tests\Feature;

use App\Models\admin;
use App\Models\products;
use App\Models\SiteSetting;
use App\Services\BrandingService;
use App\Support\AdminNav;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class ProductSizeChartTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    protected string $tempPublic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempPublic = sys_get_temp_dir().DIRECTORY_SEPARATOR.'size-chart-'.uniqid();
        File::makeDirectory($this->tempPublic.'/storage/uploads', 0777, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempPublic);

        parent::tearDown();
    }

    public function test_product_with_size_chart_shows_link_and_modal(): void
    {
        $product = $this->makeProduct(null, ['size_chart_path' => 'uploads/own-chart.png']);
        $this->makeSize($product);

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('class="size-guide-link"', false)
            ->assertSee('id="sizeChartModal"', false)
            ->assertSee(asset('storage/uploads/own-chart.png'), false);
    }

    public function test_product_without_size_chart_hides_link_and_modal(): void
    {
        SiteSetting::current()->forceFill(['size_chart_path' => 'branding/global-chart.png'])->save();
        app(BrandingService::class)->clearCache();

        $product = $this->makeProduct();
        $this->makeSize($product);

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertDontSee('class="size-guide-link"', false)
            ->assertDontSee('id="sizeChartModal"', false)
            ->assertDontSee('global-chart.png', false);
    }

    public function test_admin_can_upload_replace_and_remove_size_chart(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin');
        $category = $this->makeCategory();

        $this->saveProduct(null, $this->payload($category->id, $category->type_id, [
            'size_chart' => UploadedFile::fake()->image('chart.png'),
        ]))->assertRedirect(route('products.list'));

        $product = products::query()->firstOrFail();
        $first = $product->size_chart_path;
        $this->assertStringStartsWith('uploads/', $first);
        $this->assertFileExists($this->stored($first));

        $this->get(route('products.edit', $product->id))
            ->assertOk()
            ->assertSee('id="size-chart-section"', false)
            ->assertSee('name="size_chart"', false)
            ->assertSee('id="size-chart-remove"', false)
            ->assertSee('id="size-chart-undo"', false)
            ->assertSee(asset('storage/'.$first), false);

        $this->saveProduct($product->id, $this->payload($category->id, $category->type_id, [
            'remove_size_chart' => '0',
        ]))->assertRedirect(route('products.list'));
        $this->assertSame($first, $product->fresh()->size_chart_path);
        $this->assertFileExists($this->stored($first));

        $this->saveProduct($product->id, $this->payload($category->id, $category->type_id, [
            'size_chart' => UploadedFile::fake()->image('new-chart.jpg'),
        ]))->assertRedirect(route('products.list'));

        $second = $product->fresh()->size_chart_path;
        $this->assertNotSame($first, $second);
        $this->assertFileExists($this->stored($second));
        $this->assertFileDoesNotExist($this->stored($first));

        $this->saveProduct($product->id, $this->payload($category->id, $category->type_id, [
            'remove_size_chart' => '1',
        ]))->assertRedirect(route('products.list'));

        $this->assertNull($product->fresh()->size_chart_path);
        $this->assertFileDoesNotExist($this->stored($second));
    }

    public function test_size_chart_rejects_invalid_files(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin');
        $category = $this->makeCategory();

        $this->saveProduct(null, $this->payload($category->id, $category->type_id, [
            'size_chart' => UploadedFile::fake()->image('chart.gif'),
        ]))->assertSessionHasErrors('size_chart');

        $this->saveProduct(null, $this->payload($category->id, $category->type_id, [
            'size_chart' => UploadedFile::fake()->image('chart.png')->size(5121),
        ]))->assertSessionHasErrors('size_chart');

        $this->assertSame(0, products::count());
    }

    public function test_missing_column_returns_an_error(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin');
        $category = $this->makeCategory();
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('size_chart_path'));

        $this->saveProduct(null, $this->payload($category->id, $category->type_id, [
            'size_chart' => UploadedFile::fake()->image('chart.png'),
        ]))->assertSessionHasErrors(['size_chart' => __('products.size_chart_missing_column')]);

        $this->assertSame(0, products::count());
        $this->assertSame([], File::files($this->tempPublic.'/storage/uploads'));
    }

    public function test_global_size_chart_page_is_removed(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin');

        $this->assertFalse(Route::has('guides.admin.list'));
        $this->assertFalse(Route::has('guides.admin.sizeChart'));
        $this->assertFileDoesNotExist(resource_path('views/admin/guides/list.blade.php'));
        $this->get('/admin/guides/list')->assertNotFound();
        $this->post('/admin/guides/list')->assertNotFound();

        $routes = collect(AdminNav::sections())
            ->flatMap(fn (array $section) => $section['items'])
            ->flatMap(fn (array $item) => array_merge([$item['route'] ?? null], array_column($item['children'] ?? [], 'route')));
        $this->assertFalse($routes->contains(fn ($route) => str_starts_with((string) $route, 'guides.admin.')));

        $this->get(route('products.edit'))
            ->assertOk()
            ->assertDontSee('/admin/guides/list', false);

        $this->assertTrue(Route::has('guides.index'));
        $this->assertTrue(Route::has('guides.download'));
        $this->assertTrue(Route::has('guides.admin.edit'));
    }

    protected function makeAdmin(): admin
    {
        return admin::query()->create([
            'username' => 'chartadmin',
            'email' => 'chartadmin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => 1,
        ]);
    }

    protected function payload(int $categoryId, int $typeId, array $extra = []): array
    {
        return array_merge([
            'name' => 'Chart Dress',
            'description' => 'A dress with a size guide.',
            'price' => 300,
            'sale' => 0,
            'category_id' => $categoryId,
            'type_id' => $typeId,
            'color' => 'black',
            'quantities' => ['M' => 4],
        ], $extra);
    }

    protected function saveProduct(?int $id, array $payload): TestResponse
    {
        $original = public_path();
        $this->app->usePublicPath($this->tempPublic);

        try {
            return $this->from(route('products.edit', $id))->post(route('products.edit', $id), $payload);
        } finally {
            $this->app->usePublicPath($original);
        }
    }

    protected function stored(string $path): string
    {
        return $this->tempPublic.'/storage/'.$path;
    }
}
