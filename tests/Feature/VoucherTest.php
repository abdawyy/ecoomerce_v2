<?php

namespace Tests\Feature;

use App\Mail\AdminOrderNotificationMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Admin;
use App\Models\orders;
use App\Models\shoppingCart;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Voucher;
use App\Services\OrderDiscountService;
use App\Services\PdfService;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        $this->withSession(['locale' => 'en']);
    }

    public function test_voucher_without_condition_applies_and_is_capped_at_subtotal(): void
    {
        $voucher = $this->voucher(['amount' => 50]);

        $discount = $this->discounts()->resolve(200);
        $this->assertSame('voucher', $discount['type']);
        $this->assertSame($voucher->id, $discount['voucher']->id);
        $this->assertSame(50.0, $discount['amount']);
        $this->assertSame(150.0, $discount['merchandise']);

        $capped = $this->discounts()->resolve(30);
        $this->assertSame(30.0, $capped['amount']);
        $this->assertSame(0.0, $capped['merchandise']);
    }

    public function test_voucher_respects_minimum_order_amount(): void
    {
        $this->voucher(['amount' => 100, 'min_order_amount' => 500]);

        $this->assertNull($this->discounts()->resolve(499.99)['type']);
        $this->assertSame(100.0, $this->discounts()->resolve(500)['amount']);
        $this->assertSame(100.0, $this->discounts()->resolve(800)['amount']);
    }

    public function test_expired_and_inactive_vouchers_are_ignored(): void
    {
        $this->voucher(['amount' => 80, 'expiry_date' => now()->subDay()->toDateString()]);
        $this->voucher(['amount' => 90, 'is_active' => false]);

        $this->assertNull($this->discounts()->resolve(200)['type']);

        $this->voucher(['amount' => 20, 'expiry_date' => now()->toDateString()]);
        $this->assertSame(20.0, $this->discounts()->resolve(200)['amount']);
    }

    public function test_highest_qualifying_voucher_is_used(): void
    {
        $this->voucher(['amount' => 30]);
        $best = $this->voucher(['amount' => 70, 'min_order_amount' => 100]);
        $this->voucher(['amount' => 150, 'min_order_amount' => 1000]);

        $this->assertSame($best->id, $this->discounts()->resolve(200)['voucher']->id);
    }

    public function test_larger_discount_wins_between_voucher_and_promo(): void
    {
        $promo = $this->makePromo(['discount_percentage' => 10]);
        $voucher = $this->voucher(['amount' => 50]);

        $discount = $this->discounts()->resolve(200, $promo);
        $this->assertSame('voucher', $discount['type']);
        $this->assertNull($discount['promo']);
        $this->assertTrue($discount['promoOverridden']);

        $voucher->update(['amount' => 20]);
        $tie = $this->discounts()->resolve(200, $promo);
        $this->assertSame('voucher', $tie['type']);
        $this->assertSame(20.0, $tie['amount']);

        $voucher->update(['amount' => 10]);
        $promoWins = $this->discounts()->resolve(200, $promo);
        $this->assertSame('promo', $promoWins['type']);
        $this->assertSame(20.0, $promoWins['amount']);
        $this->assertSame(10.0, $promoWins['percent']);
        $this->assertSame($promo->id, $promoWins['promo']->id);
        $this->assertNull($promoWins['voucher']);
        $this->assertFalse($promoWins['promoOverridden']);
    }

    public function test_cart_shows_voucher_and_explains_overridden_promo(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $this->makePromo(['code' => 'SAVE10', 'discount_percentage' => 10]);
        $voucher = $this->voucher(['name' => 'Winter', 'amount' => 50]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size)])
            ->post(route('cart.promo'), ['promo_code' => 'SAVE10'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionMissing('success');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Voucher discount (Winter)')
            ->assertSee('- LE 50.00')
            ->assertSee('LE 150.00')
            ->assertSee(__('vouchers.promo_overridden'));

        $voucher->update(['amount' => 500]);
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('- LE 200.00')
            ->assertSee('href="'.route('checkout').'"', false);
    }

    public function test_guest_order_saves_voucher_and_reduced_total(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $voucher = $this->voucher(['name' => 'Winter', 'amount' => 50]);
        $this->makePromo(['code' => 'SAVE10', 'discount_percentage' => 10]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size)]);
        $this->placeOrder($city->id, ['email' => 'guest@example.com', 'promo_code' => 'SAVE10']);

        $order = orders::query()->firstOrFail();
        $this->assertNull($order->user_id);
        $this->assertSame($voucher->id, (int) $order->voucher_id);
        $this->assertSame('Winter', $order->voucher_name);
        $this->assertSame(50.0, $order->voucherDiscount());
        $this->assertNull($order->discount_code_id);
        $this->assertEquals(190, $order->total_amount);
    }

    public function test_signed_in_order_saves_voucher_and_reduced_total(): void
    {
        $user = User::factory()->create(['is_active' => 1]);
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $voucher = $this->voucher(['name' => 'Winter', 'amount' => 50, 'min_order_amount' => 200]);
        shoppingCart::create([
            'user_id' => $user->id,
            'products_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user);
        $this->placeOrder($city->id);

        $order = orders::query()->firstOrFail();
        $this->assertSame($user->id, (int) $order->user_id);
        $this->assertSame($voucher->id, (int) $order->voucher_id);
        $this->assertSame('Winter', $order->voucher_name);
        $this->assertSame(50.0, $order->voucherDiscount());
        $this->assertEquals(190, $order->total_amount);

        $this->get(route('account.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Voucher discount (Winter)')
            ->assertSee('50.00');
    }

    public function test_order_keeps_larger_promo_code(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $this->voucher(['amount' => 10]);
        $promo = $this->makePromo(['code' => 'SAVE10', 'discount_percentage' => 10]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size), 'promo_code' => 'SAVE10'])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee(__('checkout.discount').' (10%)')
            ->assertDontSee('Voucher discount');

        $this->placeOrder($city->id, ['email' => 'guest@example.com', 'promo_code' => 'SAVE10']);

        $order = orders::query()->firstOrFail();
        $this->assertSame($promo->id, (int) $order->discount_code_id);
        $this->assertNull($order->voucher_id);
        $this->assertEquals(220, $order->total_amount);
    }

    public function test_free_shipping_uses_total_after_voucher(): void
    {
        SiteSetting::current()->forceFill(['free_shipping_min_amount' => 180])->save();
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $this->voucher(['amount' => 50]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size)]);
        $this->placeOrder($city->id, ['email' => 'guest@example.com']);

        $order = orders::query()->firstOrFail();
        $this->assertSame(40.0, $order->resolvedDeliveryFee());
        $this->assertEquals(190, $order->total_amount);
    }

    public function test_voucher_line_appears_across_checkout_invoice_and_emails(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $voucher = $this->voucher(['name' => 'Winter', 'amount' => 50]);
        $this->makePromo(['code' => 'SAVE10', 'discount_percentage' => 10]);
        $line = 'Voucher discount (Winter)';

        $this->withSession([
            'cart' => $this->guestCartPayload($product, $size),
            'promo_code' => 'SAVE10',
            'checkout_token' => 'tok-v',
        ])->get(route('checkout.index'))
            ->assertOk()
            ->assertSee($line)
            ->assertSee('- LE 50.00')
            ->assertSee('const discountAmount = 50;', false)
            ->assertSee(__('vouchers.promo_overridden'));

        $this->post(route('checkout.payment.store'), $this->details($city->id, [
            'email' => 'guest@example.com',
            'promo_code' => 'SAVE10',
        ]))->assertRedirect(route('checkout.payment'));

        $this->get(route('checkout.payment'))
            ->assertOk()
            ->assertSee($line)
            ->assertSee('- LE 50.00')
            ->assertSee('LE 190.00')
            ->assertSee(__('vouchers.promo_overridden'));

        $this->post(route('checkout.order'), ['checkout_token' => 'tok-v', 'payment_method' => 'cash'])
            ->assertRedirect();
        $order = orders::query()->firstOrFail();

        $voucher->update(['name' => 'Changed', 'amount' => 5]);

        $this->get(route('checkout.receipt', $order->id))
            ->assertOk()
            ->assertSee($line)
            ->assertSee('- 50.00 LE')
            ->assertDontSee('Changed');

        $order = $order->fresh();
        $pdf = app(PdfService::class);
        $totals = $pdf->invoiceTotals($order);
        $this->assertSame(50.0, $totals['discountAmount']);
        $this->assertSame(0.0, $totals['discountPercent']);

        $data = (new \ReflectionMethod(PdfService::class, 'invoiceViewData'))->invoke($pdf, $order, 'en');
        $invoice = view('pdf.invoice', $data)->render();
        $this->assertStringContainsString($line, $invoice);
        $this->assertStringContainsString('-50.00', $invoice);

        foreach ([new OrderConfirmationMail($order), new AdminOrderNotificationMail($order)] as $mail) {
            $html = $mail->render();
            $this->assertStringContainsString($line, $html);
            $this->assertStringContainsString('50.00', $html);
            $this->assertStringNotContainsString('Changed', $html);
        }

        $voucher->delete();
        $this->actingAs($this->admin(), 'admin')
            ->get(route('order.show', $order->id))
            ->assertOk()
            ->assertSee($line)
            ->assertSee('- 50.00 LE');
    }

    public function test_admin_can_manage_vouchers(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->get(route('vouchers.list'))->assertOk()->assertSee(__('table.no_results'));
        $this->get(route('vouchers.edit'))->assertOk()->assertSee('name="has_condition"', false);

        $this->post(route('vouchers.edit'), ['name' => 'Bad', 'amount' => 0])->assertSessionHasErrors('amount');
        $this->post(route('vouchers.edit'), ['name' => 'Bad', 'amount' => 10, 'has_condition' => 1])
            ->assertSessionHasErrors('min_order_amount');

        $this->post(route('vouchers.edit'), [
            'name' => 'Winter',
            'amount' => 100,
            'has_condition' => 1,
            'min_order_amount' => 1000,
            'expiry_date' => now()->addMonth()->toDateString(),
            'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $voucher = Voucher::query()->firstOrFail();
        $this->assertSame('Winter', $voucher->name);
        $this->assertEquals(100, $voucher->amount);
        $this->assertEquals(1000, $voucher->min_order_amount);
        $this->assertTrue($voucher->is_active);

        $this->get(route('vouchers.list'))
            ->assertOk()
            ->assertSee('Winter')
            ->assertSee('1,000 LE')
            ->assertSee(__('vouchers.automatic'))
            ->assertSee('table-modern', false)
            ->assertSee('admin-table-view', false)
            ->assertSee('admin-status-pill is-on', false)
            ->assertSee('action="/admin/vouchers/status/'.$voucher->id.'"', false)
            ->assertSee(__('table.edit'));
        $this->get(route('vouchers.edit', $voucher->id))->assertOk()->assertSee('value="Winter"', false);

        $this->post(route('vouchers.edit', $voucher->id), [
            'name' => 'Spring',
            'amount' => 75,
            'min_order_amount' => 1000,
            'is_active' => 1,
        ])->assertRedirect(route('vouchers.list').'#admin-row-'.$voucher->id);

        $voucher->refresh();
        $this->assertSame('Spring', $voucher->name);
        $this->assertEquals(75, $voucher->amount);
        $this->assertNull($voucher->min_order_amount);
        $this->assertNull($voucher->expiry_date);

        $this->from(route('vouchers.list'))
            ->post(route('vouchers.toggle', $voucher->id))
            ->assertRedirect(route('vouchers.list'));
        $this->assertFalse($voucher->fresh()->is_active);
        $this->post(route('vouchers.toggle', $voucher->id));
        $this->assertTrue($voucher->fresh()->is_active);

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('vouchers.delete'));
        $this->post('/admin/vouchers/delete/'.$voucher->id)->assertNotFound();
        $this->assertSame(1, Voucher::query()->count());
    }

    public function test_voucher_list_filters(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->voucher(['name' => 'Alpha', 'amount' => 500]);
        $this->voucher(['name' => 'Bravo', 'amount' => 2000, 'code' => 'BRAVO2K']);

        $this->get(route('vouchers.list', ['search' => 'bravo2k']))->assertSee('Bravo')->assertDontSee('Alpha');
        $this->get(route('vouchers.list', ['min_amount' => '1,000']))->assertSee('Bravo')->assertDontSee('Alpha');
        $this->get(route('vouchers.list', ['max_amount' => '1,000']))->assertSee('Alpha')->assertDontSee('Bravo');
    }

    public function test_comma_formatted_amounts_are_saved_and_shown(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('vouchers.edit'), [
            'name' => 'Big',
            'amount' => '1,500.50',
            'has_condition' => 1,
            'min_order_amount' => '10,000',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $voucher = Voucher::query()->firstOrFail();
        $this->assertEquals(1500.5, $voucher->amount);
        $this->assertEquals(10000, $voucher->min_order_amount);

        $this->get(route('vouchers.edit', $voucher->id))
            ->assertSee('value="1,500.50"', false)
            ->assertSee('value="10,000"', false)
            ->assertSee('amount-format.js', false);
        $this->get(route('vouchers.list'))->assertSee('1,500.50 LE')->assertSee('10,000 LE');

        $product = $this->makeProduct(null, ['sku' => 'FMT-1']);
        $this->makeSize($product);
        $this->post(route('products.edit', $product->id), [
            'name' => $product->name,
            'description' => $product->description,
            'price' => '12,500',
            'sale' => 0,
            'category_id' => $product->category_id,
            'type_id' => $product->type_id,
            'season_id' => $product->season_id,
            'sku' => 'FMT-1',
            'color' => $product->color,
            'quantities' => ['M' => 2],
        ])->assertSessionHasNoErrors();

        $this->assertEquals(12500, $product->fresh()->price);
        $this->get(route('products.edit', $product->id))->assertOk()->assertSee('value="12,500"', false);
        $this->get(route('products.list', ['min_price' => '10,000']))
            ->assertOk()
            ->assertSee('12,500')
            ->assertSee('value="10,000"', false);
        $this->get(route('products.list', ['max_price' => '10,000']))->assertOk()->assertDontSee('12,500');
    }

    public function test_coded_voucher_applies_only_when_entered_for_guests(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $voucher = $this->voucher(['name' => 'Coded', 'code' => 'SAVE50', 'amount' => 50]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size)])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Enter promo code or voucher')
            ->assertDontSee('Voucher discount (Coded)');

        $this->post(route('cart.promo'), ['promo_code' => 'save50'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('promo_code', 'SAVE50')
            ->assertSessionHas('success', __('vouchers.applied', ['amount' => 50]));

        $this->get(route('cart.index'))->assertSee('Voucher discount (Coded)')->assertSee('value="SAVE50"', false);
        $this->get(route('checkout.index'))->assertSee('Voucher discount (Coded)');

        $this->withSession(['checkout_token' => 'tok-v'])
            ->post(route('checkout.payment.store'), $this->details($city->id, ['email' => 'g@example.com', 'promo_code' => 'SAVE50']))
            ->assertRedirect(route('checkout.payment'));
        $this->get(route('checkout.payment'))->assertSee('Voucher discount (Coded)')->assertSee('LE 190.00');

        $this->post(route('checkout.order'), ['checkout_token' => 'tok-v', 'payment_method' => 'cash'])->assertRedirect();

        $order = orders::query()->firstOrFail();
        $this->assertSame($voucher->id, (int) $order->voucher_id);
        $this->assertNull($order->discount_code_id);
        $this->assertEquals(190, $order->total_amount);
    }

    public function test_signed_in_returning_customer_can_use_voucher_code(): void
    {
        $user = User::factory()->create(['is_active' => 1]);
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        orders::create(['user_id' => $user->id, 'total_amount' => 100, 'status' => \App\Support\OrderStatus::COMPLETED, 'city_id' => $city->id]);
        $voucher = $this->voucher(['name' => 'Coded', 'code' => 'SAVE50', 'amount' => 50]);
        shoppingCart::create(['user_id' => $user->id, 'products_id' => $product->id, 'size_id' => $size->id, 'quantity' => 1]);

        $this->actingAs($user)->post(route('cart.promo'), ['promo_code' => 'SAVE50'])->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertSee('Voucher discount (Coded)');
        $this->get(route('checkout.index'))->assertSee('Voucher discount (Coded)');

        $this->placeOrder($city->id, ['promo_code' => 'SAVE50']);

        $order = orders::query()->latest('id')->firstOrFail();
        $this->assertSame($voucher->id, (int) $order->voucher_id);
        $this->assertEquals(190, $order->total_amount);
    }

    public function test_unusable_voucher_codes_are_rejected(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $city = $this->makeCity();
        $this->voucher(['code' => 'OLD', 'expiry_date' => now()->subDay()->toDateString()]);
        $this->voucher(['code' => 'OFF', 'is_active' => false]);
        $this->voucher(['code' => 'BIG', 'min_order_amount' => 1000]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size), 'checkout_token' => 'tok-v']);

        foreach (['OLD', 'OFF'] as $code) {
            $this->post(route('cart.promo'), ['promo_code' => $code])
                ->assertSessionHasErrors(['promo_code' => __('checkout.invalid_promo')]);
        }

        $minimum = __('vouchers.below_minimum', ['amount' => '1,000']);
        $this->post(route('cart.promo'), ['promo_code' => 'BIG'])->assertSessionHasErrors(['promo_code' => $minimum]);
        $this->post(route('checkout.payment.store'), $this->details($city->id, ['email' => 'g@example.com', 'promo_code' => 'BIG']))
            ->assertSessionHasErrors(['promo_code' => $minimum]);

        $this->withSession(['promo_code' => 'BIG'])->get(route('cart.index'))
            ->assertSee($minimum)
            ->assertSee('value="BIG"', false)
            ->assertDontSee('Voucher discount');
    }

    public function test_larger_of_coded_and_automatic_voucher_wins(): void
    {
        $product = $this->makeProduct(null, ['price' => 200, 'sale' => 0]);
        $size = $this->makeSize($product);
        $auto = $this->voucher(['name' => 'Auto', 'amount' => 60]);
        $coded = $this->voucher(['name' => 'Coded', 'code' => 'CODED', 'amount' => 40]);

        $this->withSession(['cart' => $this->guestCartPayload($product, $size)])
            ->post(route('cart.promo'), ['promo_code' => 'CODED'])
            ->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertSee('Voucher discount (Auto)')->assertSee(__('vouchers.code_overridden'));

        $coded->update(['amount' => 80]);
        $discount = $this->discounts()->resolveCode(200, 'CODED');
        $this->assertSame($coded->id, $discount['voucher']->id);
        $this->assertNull($discount['notice']);
        $this->assertSame($auto->id, $this->discounts()->resolveCode(200, null)['voucher']->id);
    }

    public function test_admin_saves_unique_voucher_codes(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->makePromo(['code' => 'PROMO10']);
        $payload = ['name' => 'Coded', 'amount' => 50, 'mode' => 'code', 'is_active' => 1];

        $this->post(route('vouchers.edit'), $payload)->assertSessionHasErrors('code');
        $this->post(route('vouchers.edit'), $payload + ['code' => 'promo10'])->assertSessionHasErrors('code');
        $this->post(route('vouchers.edit'), $payload + ['code' => 'winter'])->assertSessionHasNoErrors();

        $voucher = Voucher::query()->firstOrFail();
        $this->assertSame('WINTER', $voucher->code);
        $this->get(route('vouchers.list'))->assertSee('WINTER');

        $this->post(route('vouchers.edit'), $payload + ['code' => 'WINTER'])->assertSessionHasErrors('code');
        $this->post(route('vouchers.edit', $voucher->id), $payload + ['code' => 'WINTER'])->assertSessionHasNoErrors();

        $this->post(route('discountCodes.edit'), [
            'code' => 'winter',
            'discount_percentage' => 10,
            'expiry_date' => now()->addMonth()->toDateString(),
        ])->assertSessionHasErrors(['code' => __('vouchers.code_taken')]);

        $this->post(route('vouchers.edit', $voucher->id), ['mode' => 'auto', 'code' => 'WINTER'] + $payload)
            ->assertSessionHasNoErrors();
        $this->assertNull($voucher->fresh()->code);
    }

    public function test_discount_pages_render_ajax_tabs(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $voucher = $this->voucher();

        $pages = [
            [route('discountCodes.list'), 'bi-tag'],
            [route('discountCodes.edit'), 'bi-plus-circle'],
            [route('vouchers.list'), 'bi-ticket-perforated'],
            [route('vouchers.edit', $voucher->id), 'bi-ticket-perforated'],
            [route('discountCodes.freeShipping'), 'bi-truck'],
        ];

        foreach ($pages as [$url, $activeIcon]) {
            $response = $this->get($url)->assertOk()->assertSee('discount-tabs.js', false);
            $xpath = $this->xpath($response);

            $tabs = $xpath->query('//main[@id="main"]//ul[contains(@class, "discount-tabs")]//a');
            $this->assertSame(4, $tabs->length);
            foreach (['bi-tag', 'bi-plus-circle', 'bi-ticket-perforated', 'bi-truck'] as $index => $icon) {
                $this->assertStringContainsString($icon, $tabs->item($index)->getElementsByTagName('i')->item(0)->getAttribute('class'));
            }

            $active = $xpath->query('//ul[contains(@class, "discount-tabs")]//a[@aria-current="page"]');
            $this->assertSame(1, $active->length);
            $this->assertStringContainsString('active', $active->item(0)->getAttribute('class'));
            $this->assertStringContainsString($activeIcon, $active->item(0)->getElementsByTagName('i')->item(0)->getAttribute('class'));
        }

        $xpath = $this->xpath($this->get(route('vouchers.edit', $voucher->id)));
        $this->assertSame(1, $xpath->query('//main[@id="main"]//script[@data-voucher-form]')->length);

        $this->withSession(['locale' => 'ar'])->get(route('vouchers.list'))
            ->assertSee('class="discount-tabs-wrap mb-4" dir="rtl"', false);
    }

    private function xpath(TestResponse $response): \DOMXPath
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());

        return new \DOMXPath($dom);
    }

    private function voucher(array $overrides = []): Voucher
    {
        return Voucher::create(array_merge([
            'name' => 'Voucher',
            'amount' => 50,
            'min_order_amount' => null,
            'expiry_date' => null,
            'is_active' => true,
        ], $overrides));
    }

    private function discounts(): OrderDiscountService
    {
        return app(OrderDiscountService::class);
    }

    private function details(int $cityId, array $overrides = []): array
    {
        return array_merge([
            'checkout_token' => 'tok-v',
            'full_name' => 'Nour Gaser',
            'address_line1' => '12 Nile St',
            'city' => $cityId,
            'phone_number' => '01012345678',
        ], $overrides);
    }

    private function placeOrder(int $cityId, array $overrides = []): TestResponse
    {
        return $this->withSession(['checkout_token' => 'tok-v'])
            ->post(route('checkout.order'), $this->details($cityId, $overrides + ['payment_method' => 'cash']))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    private function admin(): Admin
    {
        return Admin::query()->create([
            'username' => 'voucheradmin',
            'email' => 'voucheradmin@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);
    }
}
