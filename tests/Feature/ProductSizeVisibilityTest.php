<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\orderItems;
use App\Models\orders;
use App\Models\productItems;
use App\Models\shoppingCart;
use App\Models\User;
use App\Services\GuestCartMergeService;
use App\Support\AdminAccess;
use App\Support\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class ProductSizeVisibilityTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $retiredSizes = ['XXL', 'XXXL', '4XL', '5XL', '6XL', 'S/M', 'L/XL', '10', '12', '14'];

    public function test_migration_backfill_hides_only_exact_listed_size_names(): void
    {
        $product = $this->makeProduct();
        $before = [];

        foreach (array_merge($this->retiredSizes, ['S', 'M', 'L', 'XL', 'xxl', 'XXL ', '10/', 'L/M']) as $size) {
            $item = $this->makeSize($product, [
                'size' => $size,
                'quantity' => $size === 'XXL' ? 4 : 0,
            ]);
            $before[$item->id] = [
                'products_id' => $item->products_id,
                'size' => $item->size,
                'quantity' => (int) $item->quantity,
                'updated_at' => (string) $item->updated_at,
            ];
        }

        $countBefore = productItems::query()->count();
        $this->rerunVisibilityMigration();

        $this->assertSame($countBefore, productItems::query()->count());

        foreach ($before as $id => $snapshot) {
            $row = productItems::query()->find($id);
            $this->assertNotNull($row);
            $this->assertSame($snapshot['products_id'], (int) $row->products_id);
            $this->assertSame($snapshot['size'], $row->size);
            $this->assertSame($snapshot['quantity'], (int) $row->quantity);
            $this->assertSame($snapshot['updated_at'], (string) $row->updated_at);

            $shouldHide = in_array($snapshot['size'], $this->retiredSizes, true);
            $this->assertSame($shouldHide ? 0 : 1, (int) $row->is_visible, 'Unexpected visibility for size ['.$snapshot['size'].']');
        }
    }

    public function test_hidden_sizes_are_absent_from_admin_product_page_and_store_filters(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct(null, ['name' => 'Visible Size Dress']);
        $this->ensureSku($product, 'TL-VIS-1');
        $visible = $this->makeSize($product, ['size' => 'M', 'quantity' => 3]);
        $hidden = $this->makeSize($product, ['size' => 'XXL', 'quantity' => 5]);
        $hidden->forceFill(['is_visible' => 0])->save();

        $this->actingAs($admin, 'admin')
            ->get(route('products.edit'))
            ->assertOk()
            ->assertSee('name="quantities[M]"', false)
            ->assertSee('name="quantities[S]"', false)
            ->assertDontSee('name="quantities[XXL]"', false);

        $this->actingAs($admin, 'admin')
            ->get(route('products.edit', $product->id))
            ->assertOk()
            ->assertSee('name="quantities[M]"', false)
            ->assertDontSee('name="quantities[XXL]"', false);

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('>M</label>', false)
            ->assertDontSee('>XXL</label>', false)
            ->assertSee('id="size_'.$visible->id.'"', false)
            ->assertDontSee('id="size_'.$hidden->id.'"', false);

        $this->get(route('product.List'))
            ->assertOk()
            ->assertSee('name="size" value="M"', false)
            ->assertDontSee('name="size" value="XXL"', false);

        $this->get(route('product.List', ['size' => 'XXL']))
            ->assertOk()
            ->assertDontSee('Visible Size Dress');
    }

    public function test_visible_zero_quantity_size_still_appears_as_unavailable(): void
    {
        $product = $this->makeProduct();
        $empty = $this->makeSize($product, ['size' => 'L', 'quantity' => 0]);

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('>L</label>', false)
            ->assertSee('id="size_'.$empty->id.'"', false)
            ->assertSee('disabled', false);

        $this->assertSame(1, (int) $empty->fresh()->is_visible);
    }

    public function test_updating_quantity_does_not_change_visibility(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct();
        $this->ensureSku($product, 'TL-VIS-2');
        $visible = $this->makeSize($product, ['size' => 'M', 'quantity' => 2]);
        $hidden = $this->makeSize($product, ['size' => 'XXL', 'quantity' => 6]);
        $hidden->forceFill(['is_visible' => 0])->save();

        $this->actingAs($admin, 'admin')
            ->post(route('products.edit', $product->id), $this->productPayload($product, [
                'quantities' => ['M' => 9],
            ]))
            ->assertRedirect();

        $this->assertSame(9, (int) $visible->fresh()->quantity);
        $this->assertSame(1, (int) $visible->fresh()->is_visible);
        $this->assertSame(6, (int) $hidden->fresh()->quantity);
        $this->assertSame(0, (int) $hidden->fresh()->is_visible);
        $this->assertSame('XXL', $hidden->fresh()->size);
    }

    public function test_hidden_size_cannot_be_added_updated_merged_or_purchased(): void
    {
        $user = User::factory()->create(['is_active' => 1, 'password' => bcrypt('password')]);
        $product = $this->makeProduct();
        $hidden = $this->makeSize($product, ['size' => 'XXL', 'quantity' => 4]);
        $hidden->forceFill(['is_visible' => 0])->save();
        $city = $this->makeCity();
        $message = __('cart.size_unavailable');

        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'size_id' => $hidden->id,
            'quantity' => 1,
        ])->assertStatus(422)->assertJson([
            'success' => false,
            'message' => $message,
        ]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $hidden, 1)])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($message)
            ->assertSee('XXL');

        $guestKey = $product->id.'_'.$hidden->id;
        $this->withSession(['cart' => $this->guestCartPayload($product, $hidden, 1)])
            ->post(route('cart.guest.update', $guestKey), ['quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('error', $message);

        $this->assertSame(1, (int) session('cart')[$guestKey]['quantity']);

        session(['cart' => $this->guestCartPayload($product, $hidden, 1)]);
        app(GuestCartMergeService::class)->mergeForUser($user->id);

        $this->assertDatabaseMissing('shopping_cart', [
            'user_id' => $user->id,
            'size_id' => $hidden->id,
        ]);
        $this->assertNotEmpty(session('cart'));
        $this->assertSame($message, session('error'));

        $this->actingAs($user)
            ->withSession(['cart' => $this->guestCartPayload($product, $hidden, 1)])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($message);

        shoppingCart::create([
            'user_id' => $user->id,
            'products_id' => $product->id,
            'size_id' => $hidden->id,
            'quantity' => 1,
        ]);
        $cartId = shoppingCart::where('user_id', $user->id)->value('id');

        $this->actingAs($user)
            ->post(route('cart.update', $cartId), ['quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('error', $message);
        $this->assertSame(1, (int) shoppingCart::find($cartId)->quantity);

        $this->actingAs($user)
            ->get(route('checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', $message);

        $this->actingAs($user)
            ->withSession(['checkout_token' => 'tok-hidden'])
            ->post(route('checkout.order'), [
                'checkout_token' => 'tok-hidden',
                'full_name' => $user->name,
                'address_line1' => 'Hidden size street',
                'city' => $city->id,
                'country' => 'Egypt',
                'phone_number' => '01000000000',
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', $message);

        $this->assertSame(0, orders::query()->count());
        $this->assertSame(1, shoppingCart::where('user_id', $user->id)->count());
        $this->assertSame(4, (int) $hidden->fresh()->quantity);
    }

    public function test_manual_product_save_cannot_change_a_hidden_size(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct();
        $this->ensureSku($product, 'TL-VIS-3');
        $this->makeSize($product, ['size' => 'M', 'quantity' => 2]);
        $hidden = $this->makeSize($product, ['size' => 'XXL', 'quantity' => 7]);
        $hidden->forceFill(['is_visible' => 0])->save();

        $this->actingAs($admin, 'admin')
            ->post(route('products.edit', $product->id), $this->productPayload($product, [
                'quantities' => ['M' => 2, 'XXL' => 1],
                'custom_size' => 'XXL',
                'custom_size_qty' => 3,
            ]))
            ->assertRedirect();

        $hidden->refresh();
        $this->assertSame(7, (int) $hidden->quantity);
        $this->assertSame(0, (int) $hidden->is_visible);
        $this->assertSame('XXL', $hidden->size);
        $this->assertSame($product->id, (int) $hidden->products_id);
    }

    public function test_custom_size_that_only_resembles_a_listed_name_stays_visible(): void
    {
        $product = $this->makeProduct();
        $lookalikes = ['xxl', 'XXL ', '10/', 'L/M'];

        foreach ($lookalikes as $size) {
            $this->makeSize($product, ['size' => $size, 'quantity' => 1]);
        }

        $this->rerunVisibilityMigration();

        foreach ($lookalikes as $size) {
            $row = productItems::query()->where('products_id', $product->id)->where('size', $size)->first();
            $this->assertNotNull($row);
            $this->assertSame(1, (int) $row->is_visible);
        }

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('>xxl</label>', false)
            ->assertSee('>10/</label>', false)
            ->assertSee('>L/M</label>', false);
    }

    public function test_newly_created_size_is_visible_by_default(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct();
        $this->ensureSku($product, 'TL-VIS-4');
        $this->makeSize($product, ['size' => 'M', 'quantity' => 2]);

        $created = $this->makeSize($product, ['size' => 'Petite', 'quantity' => 1]);
        $this->assertSame(1, (int) $created->fresh()->is_visible);

        $this->actingAs($admin, 'admin')
            ->post(route('products.edit', $product->id), $this->productPayload($product, [
                'quantities' => ['M' => 2],
                'custom_size' => 'Tall',
                'custom_size_qty' => 4,
            ]))
            ->assertRedirect();

        $saved = productItems::query()->where('products_id', $product->id)->where('size', 'Tall')->first();
        $this->assertNotNull($saved);
        $this->assertSame(1, (int) $saved->is_visible);
        $this->assertSame(4, (int) $saved->quantity);
    }

    public function test_setting_hidden_row_visible_again_shows_the_size(): void
    {
        $product = $this->makeProduct();
        $hidden = $this->makeSize($product, ['size' => 'XXL', 'quantity' => 2]);
        $hidden->forceFill(['is_visible' => 0])->save();

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertDontSee('>XXL</label>', false);

        DB::table('product_items')->where('id', $hidden->id)->update(['is_visible' => 1]);

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('>XXL</label>', false);
    }

    public function test_existing_order_still_displays_saved_size_name(): void
    {
        $user = User::factory()->create(['is_active' => 1]);
        $product = $this->makeProduct();
        $hidden = $this->makeSize($product, ['size' => 'XXL', 'quantity' => 2]);
        $hidden->forceFill(['is_visible' => 0])->save();
        $city = $this->makeCity();

        $order = orders::create([
            'user_id' => $user->id,
            'total_amount' => 180,
            'status' => OrderStatus::PENDING,
            'city_id' => $city->id,
        ]);
        orderItems::create([
            'orders_id' => $order->id,
            'products_id' => $product->id,
            'quantity' => 1,
            'size_id' => $hidden->id,
            'size' => 'XXL',
            'price' => 180,
        ]);

        $this->actingAs($user)
            ->get(route('account.orders.show', $order->id))
            ->assertOk()
            ->assertSee('XXL');

        $this->assertSame('XXL', orderItems::query()->where('orders_id', $order->id)->value('size'));
    }

    private function rerunVisibilityMigration(): void
    {
        $migration = require database_path('migrations/2026_12_23_000001_add_is_visible_to_product_items.php');
        $migration->up();
    }

    private function makeAdmin(): Admin
    {
        return Admin::query()->create([
            'username' => 'size-admin-'.uniqid(),
            'email' => uniqid('size-admin-', true).'@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);
    }

    private function ensureSku($product, string $sku): void
    {
        if (Schema::hasColumn('products', 'sku')) {
            $product->sku = $sku;
            $product->save();
        }
    }

    private function productPayload($product, array $extra = []): array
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
