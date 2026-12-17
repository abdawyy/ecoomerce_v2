<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class DiscountedPriceTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    public function test_sale_price_rounds_to_the_nearest_pound_everywhere_it_is_charged(): void
    {
        $product = $this->makeProduct(null, [
            'name' => 'Rounded Jacket',
            'price' => 5889,
            'sale' => 10,
        ]);
        $this->makeSize($product);

        $this->assertEquals(5300, $product->discountedUnitPrice());

        $unchanged = $this->makeProduct(null, ['price' => 5889.5, 'sale' => 0]);
        $this->assertEquals(5889.5, $unchanged->discountedUnitPrice());

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('5,300.00', false)
            ->assertDontSee('5,300.10', false);
    }
}
