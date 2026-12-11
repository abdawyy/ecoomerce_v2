<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\HomeBrandTile;
use App\Services\BrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class ShopByBrandTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    public function test_homepage_hides_the_section_when_no_tiles_exist(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('shop-brands-title', false)
            ->assertSee('home-rise', false)
            ->assertSee('--rise: 0', false)
            ->assertSee('--rise: 1', false)
            ->assertSee('--rise: 3', false);
    }

    public function test_homepage_shows_logo_cards_and_dot_pager(): void
    {
        $names = [
            'Columbia',
            'GUESS',
            'Hugo Boss',
            'Jack & Jones',
            "Levi's",
        ];

        foreach ($names as $order => $name) {
            $type = $this->makeType(['name' => $name]);
            HomeBrandTile::query()->create([
                'sort_order' => $order + 1,
                'image_path' => 'assets/img/brands/guess.svg',
                'type_id' => $type->id,
                'is_active' => 1,
            ]);
        }

        $inactive = $this->makeType(['name' => 'Hidden Label', 'is_active' => 0]);
        HomeBrandTile::query()->create([
            'sort_order' => 9,
            'image_path' => 'assets/img/brands/guess.svg',
            'type_id' => $inactive->id,
            'is_active' => 1,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(5, substr_count($html, 'shop-brand-card'));
        $this->assertSame(1, substr_count($html, 'shop-brands-track'));
        $this->assertSame(1, substr_count($html, 'shop-brands-dots'));
        $this->assertStringNotContainsString('shop-brands-mosaic', $html);
        $this->assertStringContainsString('Discover our featured brands', $html);
        $this->assertStringContainsString('alt="Columbia"', $html);
        $this->assertStringContainsString('alt="Levi&#039;s"', $html);
        $this->assertStringNotContainsString('Hidden Label', $html);
        $this->assertStringContainsString('type_id=', $html);
        $this->assertStringContainsString('home-rise', $html);
        $this->assertStringContainsString('--rise: 4', $html);
        $this->assertTrue(strpos($html, 'id="shop-brands-title"') < strpos($html, 'id="newCollection"') || ! str_contains($html, 'id="newCollection"'));
    }

    public function test_admin_can_add_a_plate_without_deleting_a_shipped_svg(): void
    {
        $admin = Admin::query()->create([
            'username' => 'brandadmin',
            'email' => 'brandadmin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => \App\Support\AdminAccess::roleId(\App\Support\AdminAccess::SUPER),
        ]);
        $type = $this->makeType(['name' => 'Columbia']);
        $shipped = public_path('assets/img/brands/columbia.svg');
        $this->assertFileExists($shipped);

        $existing = HomeBrandTile::query()->create([
            'sort_order' => 1,
            'image_path' => 'assets/img/brands/columbia.svg',
            'type_id' => $type->id,
            'is_active' => 1,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.homeBrands.edit'))
            ->assertOk()
            ->assertSee('Columbia');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.homeBrands.update'), [
                'tiles_present' => 1,
                'tiles' => [
                    [
                        'id' => $existing->id,
                        'type_id' => $type->id,
                        'sort_order' => 1,
                        'is_active' => 1,
                        'image' => UploadedFile::fake()->image('columbia-plate.jpg', 800, 500),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.homeBrands.edit'));

        $existing->refresh();
        $this->assertNotSame('assets/img/brands/columbia.svg', $existing->image_path);
        $this->assertFileExists($shipped);
        $this->assertNotEmpty(app(BrandingService::class)->shopBrandTiles());
    }
};
