<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SiteSetting;
use App\Services\BrandingService;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class ShippingPolicyTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    public function test_migration_seeds_both_languages(): void
    {
        $settings = SiteSetting::query()->firstOrFail();

        $this->assertSame('Shipping Policy', $settings->shipping_policy_title_en);
        $this->assertSame('سياسة الشحن', $settings->shipping_policy_title_ar);
        $this->assertStringContainsString('1. Order Processing', $settings->shipping_policy_body_en);
        $this->assertStringContainsString('6. تواصل معنا', $settings->shipping_policy_body_ar);
    }

    public function test_headings_are_grouped_with_their_paragraphs(): void
    {
        app()->setLocale('en');
        $sections = app(BrandingService::class)->shippingPolicySections();

        $this->assertCount(6, $sections);
        $this->assertSame('1. Order Processing', $sections[0]['heading']);
        $this->assertCount(1, $sections[0]['paragraphs']);
        $this->assertStringStartsWith('All orders are processed', $sections[0]['paragraphs'][0]);
        $this->assertSame('6. Contact Us', $sections[5]['heading']);
    }

    public function test_legal_page_follows_locale_and_footer_links_to_it(): void
    {
        $footerLink = 'href="'.route('legal').'#shipping"';

        $this->withSession(['locale' => 'en'])->get(route('legal'))
            ->assertOk()
            ->assertSee('href="#shipping"', false)
            ->assertSee('id="shipping"', false)
            ->assertSee($footerLink, false)
            ->assertSee('Shipping Policy')
            ->assertSeeInOrder(['1. Order Processing', 'All orders are processed', '2. Shipping Time'])
            ->assertDontSee('معالجة الطلبات');

        $this->withSession(['locale' => 'ar'])->get(route('legal'))
            ->assertOk()
            ->assertSee($footerLink, false)
            ->assertSee('سياسة الشحن')
            ->assertSeeInOrder(['1. معالجة الطلبات', 'تتم معالجة جميع الطلبات', '2. وقت الشحن'])
            ->assertDontSee('Order Processing');

        $product = $this->makeProduct();
        $this->makeSize($product);
        $this->withSession(['locale' => 'en'])->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee($footerLink, false);
    }

    public function test_admin_can_edit_and_hide_shipping_policy(): void
    {
        $admin = Admin::query()->create([
            'username' => 'policyadmin',
            'email' => 'policyadmin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.shippingPolicy'))
            ->assertOk()
            ->assertSee('1. Order Processing')
            ->assertSee('1. معالجة الطلبات');

        $this->post(route('admin.settings.shippingPolicy.update'), [
            'shipping_policy_title_en' => 'Delivery',
            'shipping_policy_title_ar' => 'التوصيل',
            'shipping_policy_body_en' => "1. Fast\r\n\r\nShips tomorrow.",
            'shipping_policy_body_ar' => "1. سريع\n\nيشحن غدًا.",
        ])->assertRedirect(route('admin.settings.shippingPolicy'));

        $settings = SiteSetting::current();
        $this->assertSame('Delivery', $settings->shipping_policy_title_en);
        $this->assertSame('التوصيل', $settings->shipping_policy_title_ar);

        $this->withSession(['locale' => 'en'])->get(route('legal'))
            ->assertSee('Delivery')
            ->assertSee('Ships tomorrow.')
            ->assertDontSee('Order Processing');

        $this->post(route('admin.settings.shippingPolicy.update'), [
            'shipping_policy_title_en' => 'Delivery',
            'shipping_policy_title_ar' => 'التوصيل',
            'shipping_policy_body_en' => '',
            'shipping_policy_body_ar' => '',
        ])->assertRedirect(route('admin.settings.shippingPolicy'));

        $this->assertNull(SiteSetting::current()->shipping_policy_body_en);

        foreach (['en', 'ar'] as $locale) {
            $this->withSession(['locale' => $locale])->get(route('legal'))
                ->assertOk()
                ->assertDontSee('#shipping', false)
                ->assertDontSee('id="shipping"', false);
        }
    }

    public function test_city_options_show_only_names_and_summary_keeps_delivery_fee(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity(['name' => 'Cairo', 'price' => 40]);

        $response = $this->withSession([
            'locale' => 'en',
            'cart' => $this->guestCartPayload($product, $size),
            '_old_input' => ['city' => $city->id],
        ])->get(route('checkout.index'));

        $response->assertOk()
            ->assertDontSee('updateCityLabels', false)
            ->assertSee('dataset.fee', false)
            ->assertSee('LE 240.00');

        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);

        $option = $xpath->query('//select[@id="city"]/option[@value="'.$city->id.'"]')->item(0);
        $this->assertNotNull($option);
        $this->assertSame('Cairo', trim($option->textContent));
        $this->assertEquals(40, $option->getAttribute('data-fee'));

        $delivery = $xpath->query('//*[@id="checkout-delivery"]')->item(0);
        $this->assertSame('LE 40.00', trim($delivery->textContent));
    }
}
