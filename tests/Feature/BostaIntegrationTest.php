<?php

namespace Tests\Feature;

use App\Mail\AdminOrderNotificationMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\addresses;
use App\Models\Admin;
use App\Models\orderItems;
use App\Models\orders;
use App\Models\payments;
use App\Models\shoppingCart;
use App\Models\User;
use App\Services\BostaLogistics;
use App\Services\BostaService;
use App\Support\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class BostaIntegrationTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.bosta.key' => 'test-key',
            'services.bosta.webhook_token' => 'test-webhook-token',
            'services.bosta.base_url' => 'https://app.bosta.co',
            'services.bosta.fulfillment_key' => '',
            'services.bosta.fulfillment_base_url' => 'https://api-fulfillment.bosta.co/api/v1',
        ]);
        Cache::forget('bosta.ff.zones');
    }

    public function test_create_sends_sku_with_size_and_cash_cod(): void
    {
        Http::fake([
            'app.bosta.co/*' => Http::response([
                'data' => ['_id' => 'del-1', 'trackingNumber' => '47680643'],
            ], 200),
        ]);

        $order = $this->orderWithLines();

        app(BostaService::class)->createForOrder($order);

        $fresh = $order->fresh();
        $this->assertSame('del-1', $fresh->bosta_delivery_id);
        $this->assertSame('47680643', $fresh->bosta_tracking_number);
        $this->assertNull($fresh->bosta_error);
        $this->assertSame(OrderStatus::PENDING, $fresh->status);

        Http::assertSent(function ($request) use ($order) {
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->url() === 'https://app.bosta.co/api/v2/deliveries'
                && $request->hasHeader('Authorization', 'test-key')
                && $data['type'] === 10
                && $data['cod'] == 180
                && $data['businessReference'] === (string) $order->id
                && $data['receiver']['firstName'] === 'Nour'
                && $data['receiver']['lastName'] === 'Gaser'
                && $data['receiver']['phone'] === '01023973877'
                && $data['dropOffAddress']['city'] === 'Cairo'
                && $data['dropOffAddress']['firstLine'] === '12 Nile St'
                && ! array_key_exists('zoneId', $data['dropOffAddress'])
                && str_contains($data['specs']['packageDetails']['description'], 'TL-00012-M x2')
                && str_contains($data['notes'], 'TL-00012-M x2')
                && str_contains($data['notes'], 'P'.$order->orderItems->last()->products_id.'-L x1')
                && $data['webhookCustomHeaders']['X-Bosta-Token'] === 'test-webhook-token';
        });

        app(BostaService::class)->createForOrder($fresh);
        Http::assertSentCount(1);
    }

    public function test_instapay_sends_zero_cod(): void
    {
        Http::fake([
            'app.bosta.co/*' => Http::response([
                '_id' => 'del-2',
                'trackingNumber' => '47680644',
            ], 200),
        ]);

        $order = $this->orderWithLines('instapay');

        app(BostaService::class)->createForOrder($order);

        Http::assertSent(fn ($request) => $request->data()['cod'] == 0);
        $this->assertSame('47680644', $order->fresh()->bosta_tracking_number);
    }

    public function test_bosta_outage_or_rejection_keeps_the_order_pending(): void
    {
        $order = $this->orderWithLines();

        $this->fakeBosta(['*' => Http::response('unavailable', 500)]);
        app(BostaService::class)->createForOrder($order);
        $order->refresh();
        $this->assertSame(OrderStatus::PENDING, $order->status);
        $this->assertNull($order->bosta_tracking_number);
        $this->assertStringContainsString('unavailable', $order->bosta_error);

        $this->fakeBosta(function () {
            throw new ConnectionException('timed out');
        });
        app(BostaService::class)->createForOrder($order->fresh());
        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
        $this->assertStringContainsString('unavailable', $order->fresh()->bosta_error);

        $this->fakeBosta(['*' => Http::response(['message' => 'city is invalid'], 422)]);
        app(BostaService::class)->createForOrder($order->fresh());
        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
        $this->assertStringContainsString('422', $order->fresh()->bosta_error);

        $this->fakeBosta(['*' => Http::response('not-json', 200)]);
        app(BostaService::class)->createForOrder($order->fresh());
        $this->assertNull($order->fresh()->bosta_tracking_number);
        $this->assertStringContainsString('unreadable', $order->fresh()->bosta_error);
    }

    public function test_checkout_still_confirms_when_bosta_is_down(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        Mail::fake();

        $user = User::factory()->create(['is_active' => 1, 'name' => 'Nour Gaser']);
        $product = $this->makeProduct(null, ['sku' => 'TL-00012']);
        $size = $this->makeSize($product, ['quantity' => 5]);
        $city = $this->makeCity(['name' => 'Cairo']);

        shoppingCart::create([
            'user_id' => $user->id,
            'products_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['checkout_token' => 'tok-bosta'])
            ->post(route('checkout.order'), [
                'checkout_token' => 'tok-bosta',
                'full_name' => 'Nour Gaser',
                'address_line1' => '12 Nile St',
                'city' => $city->id,
                'country' => 'Egypt',
                'phone_number' => '01023973877',
                'payment_method' => 'cash',
            ]);

        $response->assertRedirect();
        $order = orders::query()->firstOrFail();
        $this->assertSame(OrderStatus::PENDING, $order->status);
        $this->assertNull($order->bosta_tracking_number);
        $this->assertNull($order->bosta_error);
        $this->assertSame(4, (int) $size->fresh()->quantity);
        Http::assertNothingSent();

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertDontSee('Bosta is unavailable');

        $this->actingAs($this->makeAdmin(), 'admin')
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::PROCESSING])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::PROCESSING, $order->status);
        $this->assertNull($order->bosta_tracking_number);
        $this->assertStringContainsString('unavailable', (string) $order->bosta_error);

        $loaded = $order->fresh(['orderItems.product', 'user', 'guestUser', 'address', 'cities', 'payments', 'discountCodes']);
        $confirmation = (new OrderConfirmationMail($loaded))->render();
        $this->assertStringContainsString('TL-00012-M', $confirmation);
        $this->assertStringContainsString('Cash', $confirmation);
        $this->assertStringNotContainsString('We will contact you on WhatsApp to complete your Instapay payment.', $confirmation);
        $this->assertStringContainsString('TL-00012-M', (new AdminOrderNotificationMail($loaded))->render());
        $this->assertStringContainsString('Cash', (new AdminOrderNotificationMail($loaded))->render());
        $this->assertStringContainsString('Cash', (new OrderStatusUpdatedMail($loaded))->render());

        $this->actingAs($user)
            ->get(route('account.orders.show', $order->id))
            ->assertOk()
            ->assertSee('TL-00012-M', false);

        $this->actingAs($this->makeAdmin('statusadmin-down'), 'admin')
            ->get(route('order.show', $order->id))
            ->assertOk()
            ->assertSee('Bosta is unavailable', false)
            ->assertSee('TL-00012-M', false);
    }

    public function test_checkout_creates_the_bosta_delivery(): void
    {
        Http::fake([
            'app.bosta.co/*' => Http::response([
                'data' => ['_id' => 'del-checkout', 'trackingNumber' => '99001'],
            ], 200),
            '*' => Http::response('ok', 200),
        ]);

        $user = User::factory()->create(['is_active' => 1, 'name' => 'Nour Gaser']);
        $product = $this->makeProduct(null, ['sku' => 'TL-00018']);
        $size = $this->makeSize($product, ['size' => 'L']);
        $city = $this->makeCity();

        shoppingCart::create([
            'user_id' => $user->id,
            'products_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->withSession(['checkout_token' => 'tok-bosta-ok'])
            ->post(route('checkout.order'), [
                'checkout_token' => 'tok-bosta-ok',
                'full_name' => 'Nour Gaser',
                'address_line1' => '12 Nile St',
                'city' => $city->id,
                'country' => 'Egypt',
                'phone_number' => '01023973877',
                'payment_method' => 'instapay',
            ])
            ->assertRedirect();

        $order = orders::query()->firstOrFail();
        $this->assertNull($order->bosta_tracking_number);
        $this->assertSame(OrderStatus::PENDING, $order->status);
        Http::assertNothingSent();

        $this->actingAs($this->makeAdmin(), 'admin')
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::PROCESSING])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('99001', $order->bosta_tracking_number);
        $this->assertSame(OrderStatus::PROCESSING, $order->status);

        $loaded = $order->fresh(['orderItems.product', 'user', 'guestUser', 'address', 'cities', 'payments', 'discountCodes']);
        $confirmation = (new OrderConfirmationMail($loaded))->render();
        $this->assertStringContainsString('Instapay', $confirmation);
        $this->assertStringContainsString('We will contact you on WhatsApp to complete your Instapay payment.', $confirmation);
        $adminMail = (new AdminOrderNotificationMail($loaded))->render();
        $this->assertStringContainsString('Instapay', $adminMail);
        $this->assertStringNotContainsString('We will contact you on WhatsApp to complete your Instapay payment.', $adminMail);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/api/v2/deliveries') || $request->method() !== 'POST') {
                return false;
            }

            $data = $request->data();

            return $data['cod'] == 0
                && str_contains($data['specs']['packageDetails']['description'], 'TL-00018-L x1');
        });
    }

    public function test_webhook_rejects_a_bad_token_and_ignores_garbage(): void
    {
        Mail::fake();
        $order = $this->trackedOrder();

        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, 41))
            ->assertStatus(401);
        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);

        $this->call('POST', '/webhooks/bosta', [], [], [], [
            'HTTP_X_BOSTA_TOKEN' => 'test-webhook-token',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '<<<')->assertOk();

        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, 30), $this->bostaHeaders())
            ->assertOk();

        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
        $this->assertSame(5, (int) $order->orderItems->first()->productItems->fresh()->quantity);
        Mail::assertNothingSent();
    }

    public function test_webhook_state_41_and_45_email_once_and_do_not_touch_stock(): void
    {
        Mail::fake();
        $order = $this->trackedOrder();
        $stock = (int) $order->orderItems->first()->productItems->quantity;

        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, '41'), $this->bostaHeaders())
            ->assertOk();
        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, 41), $this->bostaHeaders())
            ->assertOk();

        $this->assertSame(OrderStatus::OUT_FOR_DELIVERY, $order->fresh()->status);
        $this->assertSame($stock, (int) $order->orderItems->first()->productItems->fresh()->quantity);
        Mail::assertSent(OrderStatusUpdatedMail::class, 1);

        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, 45), $this->bostaHeaders())
            ->assertOk();
        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, 45), $this->bostaHeaders())
            ->assertOk();

        $this->assertSame(OrderStatus::COMPLETED, $order->fresh()->status);
        $this->assertSame($stock, (int) $order->orderItems->first()->productItems->fresh()->quantity);
        Mail::assertSent(OrderStatusUpdatedMail::class, 2);
    }

    public function test_webhook_does_not_move_a_cancelled_order_or_a_mismatched_tracking_number(): void
    {
        Mail::fake();
        $order = $this->trackedOrder(OrderStatus::CANCELLED);
        $stock = (int) $order->orderItems->first()->productItems->quantity;

        $this->postJson(route('webhooks.bosta'), $this->webhookBody($order, 45), $this->bostaHeaders())
            ->assertOk();

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame($stock, (int) $order->orderItems->first()->productItems->fresh()->quantity);
        Mail::assertNothingSent();

        $open = $this->trackedOrder();
        $body = $this->webhookBody($open, 41);
        $body['trackingNumber'] = 'someone-else';

        $this->postJson(route('webhooks.bosta'), $body, $this->bostaHeaders())->assertOk();
        $this->assertSame(OrderStatus::PENDING, $open->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_admin_cancel_terminates_bosta_without_rolling_back_the_order(): void
    {
        Mail::fake();
        $admin = $this->makeAdmin();
        $order = $this->trackedOrder();
        $order->forceFill(['bosta_delivery_id' => 'del-9'])->save();

        Http::fake(['*' => Http::response('ok', 200)]);

        $this->actingAs($admin, 'admin')
            ->from(route('order.list'))
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::PROCESSING])
            ->assertRedirect()
            ->assertSessionHas('success');
        Http::assertNothingSent();

        $this->actingAs($admin, 'admin')
            ->from(route('order.list'))
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::CANCELLED])
            ->assertRedirect()
            ->assertSessionHas('success', __('admin.order_status_updated_email_sent'));

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertNull($order->fresh()->bosta_error);
        Http::assertSent(function ($request) {
            return $request->method() === 'DELETE'
                && $request->url() === 'https://app.bosta.co/api/v2/deliveries/business/del-9/terminate'
                && $request->hasHeader('Authorization', 'test-key');
        });
        Http::assertSentCount(1);

        $this->actingAs($admin, 'admin')
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::CANCELLED]);
        Http::assertSentCount(1);

        Mail::assertSent(OrderStatusUpdatedMail::class, 2);
    }

    public function test_admin_cancel_survives_a_bosta_terminate_failure(): void
    {
        Mail::fake();
        $order = $this->trackedOrder();
        $order->forceFill(['bosta_delivery_id' => 'del-9', 'bosta_error' => 'old'])->save();

        $this->fakeBosta(function () {
            throw new ConnectionException('timed out');
        });

        $this->actingAs($this->makeAdmin(), 'admin')
            ->from(route('order.list'))
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::CANCELLED])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::CANCELLED, $fresh->status);
        $this->assertStringContainsString('unavailable', $fresh->bosta_error);

        $this->fakeBosta(['*' => Http::response('Delivery already terminated', 400)]);
        $again = $this->trackedOrder();
        $again->forceFill(['bosta_delivery_id' => 'del-8', 'bosta_error' => 'old'])->save();

        $this->actingAs($this->makeAdmin('otheradmin'), 'admin')
            ->from(route('order.list'))
            ->put(route('order.changeStatus', $again->id), ['status' => OrderStatus::CANCELLED]);

        $this->assertSame(OrderStatus::CANCELLED, $again->fresh()->status);
        $this->assertNull($again->fresh()->bosta_error);
    }

    public function test_admin_cancel_without_a_delivery_does_not_call_bosta(): void
    {
        Mail::fake();
        Http::fake();
        $order = $this->trackedOrder();

        $this->actingAs($this->makeAdmin(), 'admin')
            ->from(route('order.list'))
            ->put(route('order.changeStatus', $order->id), ['status' => OrderStatus::CANCELLED])
            ->assertRedirect();

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        Http::assertNothingSent();
    }

    protected function orderWithLines(string $method = 'cash'): orders
    {
        $user = User::factory()->create(['name' => 'Nour Gaser', 'email' => 'buyer@example.com']);
        $city = $this->makeCity(['name' => 'Cairo']);
        $address = addresses::create([
            'user_id' => $user->id,
            'address_line1' => '12 Nile St',
            'address_line2' => 'Near the school',
            'city' => (string) $city->id,
            'country' => 'Egypt',
            'phone_number' => '01023973877',
        ]);
        $withSku = $this->makeProduct(null, ['sku' => 'TL-00012']);
        $withoutSku = $this->makeProduct(null, ['name' => 'Plain Shirt', 'sku' => null]);
        $order = orders::create([
            'user_id' => $user->id,
            'total_amount' => 180,
            'status' => OrderStatus::PENDING,
            'city_id' => $city->id,
            'address_id' => $address->id,
        ]);
        orderItems::create([
            'orders_id' => $order->id,
            'products_id' => $withSku->id,
            'quantity' => 2,
            'size' => 'M',
            'price' => 100,
        ]);
        orderItems::create([
            'orders_id' => $order->id,
            'products_id' => $withoutSku->id,
            'quantity' => 1,
            'size' => 'L',
            'price' => 80,
        ]);
        payments::create([
            'orders_id' => $order->id,
            'amount' => 180,
            'status' => 'pending',
            'payment_method' => $method,
        ]);

        return $order->fresh(['orderItems']);
    }

    protected function trackedOrder(string $status = OrderStatus::PENDING): orders
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(null, ['sku' => 'TL-'.substr(uniqid(), -8)]);
        $size = $this->makeSize($product, ['quantity' => 5]);
        $order = orders::create([
            'user_id' => $user->id,
            'total_amount' => 90,
            'status' => $status,
            'city_id' => $this->makeCity()->id,
            'bosta_tracking_number' => 'TN-'.$user->id,
        ]);
        orderItems::create([
            'orders_id' => $order->id,
            'products_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => 1,
            'size' => 'M',
            'price' => 90,
        ]);

        return $order->fresh(['orderItems.productItems']);
    }

    protected function fulfillmentReadyOrder(string $area = 'Abdeen'): orders
    {
        $order = $this->trackedOrder();
        $address = addresses::create([
            'user_id' => $order->user_id,
            'address_line1' => '12 Nile St',
            'city' => (string) $order->city_id,
            'country' => $area,
            'phone_number' => '01023973877',
        ]);
        $order->forceFill([
            'bosta_tracking_number' => null,
            'bosta_delivery_id' => null,
            'address_id' => $address->id,
        ])->save();

        return $order->fresh(['orderItems.product', 'address', 'cities', 'payments']);
    }

    protected function webhookBody(orders $order, mixed $state): array
    {
        return [
            'state' => $state,
            'businessReference' => (string) $order->id,
            'trackingNumber' => $order->bosta_tracking_number,
        ];
    }

    protected function bostaHeaders(): array
    {
        return ['X-Bosta-Token' => 'test-webhook-token'];
    }

    protected function fakeBosta(mixed $callback): void
    {
        Http::swap(new Factory);
        Http::fake($callback);
    }

    public function test_fulfillment_create_uses_x_api_key_and_sku_code(): void
    {
        config(['services.bosta.fulfillment_key' => 'boost-test']);
        Http::fake([
            'api-fulfillment.bosta.co/api/v1/inventory/products/*' => Http::response([
                'data' => ['skuCode' => 'tl-00012', 'availableQuantity' => 9],
            ], 200),
            'api-fulfillment.bosta.co/api/v1/zones' => Http::response([
                'data' => [[
                    'cityId' => 'FceDyHXwpSYYF9zGW',
                    'cityName' => 'Cairo',
                    'districts' => [[
                        'districtId' => 'zDdEL5RT52B',
                        'districtName' => 'Abdeen',
                        'dropOffAvailability' => true,
                    ]],
                ]],
            ], 200),
            'api-fulfillment.bosta.co/api/v1/orders' => Http::response([
                'data' => ['order' => ['id' => 'B12345']],
            ], 201),
        ]);

        $order = $this->trackedOrder();
        $address = addresses::create([
            'user_id' => $order->user_id,
            'address_line1' => '12 Nile St',
            'city' => (string) $order->city_id,
            'country' => 'Abdeen',
            'phone_number' => '01023973877',
        ]);
        $order->forceFill([
            'bosta_tracking_number' => null,
            'bosta_delivery_id' => null,
            'address_id' => $address->id,
        ])->save();
        $order->orderItems->first()->product->forceFill(['sku' => 'TL.WN.JK.MK.1'])->save();

        app(BostaLogistics::class)->createForOrder($order->fresh(['orderItems.product', 'address', 'cities', 'payments']));

        $this->assertSame('ff:B12345', $order->fresh()->bosta_delivery_id);
        Http::assertSent(function ($request) {
            $webhook = (string) ($request->data()['externalPlatform']['webhookUrl'] ?? '');

            return $request->method() === 'POST'
                && str_ends_with(parse_url($request->url(), PHP_URL_PATH) ?? '', '/orders')
                && $request->header('x-api-key')[0] === 'boost-test'
                && $request->data()['items'][0]['skuCode'] === 'TL.WN.JK.MK.1-M'
                && ! str_contains($webhook, 'token=')
                && ($request->data()['webhookCustomHeaders']['X-Bosta-Token'] ?? null) === 'test-webhook-token';
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/deliveries'));
    }

    public function test_fulfillment_falls_back_to_shipping_when_stock_is_zero(): void
    {
        config(['services.bosta.fulfillment_key' => 'boost-test']);
        Http::fake([
            'api-fulfillment.bosta.co/api/v1/inventory/products/*' => Http::response([
                'data' => ['skuCode' => 'tl-00012', 'availableQuantity' => 0],
            ], 200),
            'app.bosta.co/*' => Http::response([
                'data' => ['_id' => 'del-ship', 'trackingNumber' => '88001'],
            ], 200),
        ]);

        $order = $this->trackedOrder();
        $order->forceFill(['bosta_tracking_number' => null, 'bosta_delivery_id' => null])->save();
        app(BostaLogistics::class)->createForOrder($order->fresh(['orderItems.product']));

        $this->assertSame('88001', $order->fresh()->bosta_tracking_number);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/deliveries'));
    }

    public function test_fulfillment_webhook_marks_out_for_delivery(): void
    {
        $order = $this->trackedOrder();
        $order->forceFill([
            'bosta_delivery_id' => 'ff:B12345',
            'bosta_tracking_number' => null,
        ])->save();

        $this->postJson(route('webhooks.bosta-fulfillment'), [
            'id' => 'B12345',
            'uniqueOrderReference' => (string) $order->id,
            'status' => 'OUT_FOR_DELIVERY',
            'trackingNumber' => 'FF-99',
        ], $this->bostaHeaders())->assertOk();

        $this->assertSame(OrderStatus::OUT_FOR_DELIVERY, $order->fresh()->status);
        $this->assertSame('FF-99', $order->fresh()->bosta_tracking_number);
    }

    public function test_fulfillment_webhook_rejects_a_missing_or_query_token(): void
    {
        $order = $this->trackedOrder();
        $order->forceFill(['bosta_delivery_id' => 'ff:B12345', 'bosta_tracking_number' => null])->save();
        $body = [
            'id' => 'B12345',
            'status' => 'DELIVERED',
            'trackingNumber' => 'FF-99',
        ];

        $this->postJson(route('webhooks.bosta-fulfillment'), $body)->assertStatus(401);
        $this->postJson(route('webhooks.bosta-fulfillment', ['token' => 'test-webhook-token']), $body)->assertStatus(401);

        config(['services.bosta.webhook_token' => '']);
        $this->postJson(route('webhooks.bosta-fulfillment'), $body, $this->bostaHeaders())->assertStatus(401);
        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
    }

    public function test_fulfillment_webhook_requires_a_matching_tracking_number(): void
    {
        $order = $this->trackedOrder();
        $order->forceFill(['bosta_delivery_id' => 'ff:B12345'])->save();

        $this->postJson(route('webhooks.bosta-fulfillment'), [
            'id' => 'B12345',
            'status' => 'DELIVERED',
            'trackingNumber' => 'someone-else',
        ], $this->bostaHeaders())->assertOk();

        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
        $this->assertSame('TN-'.$order->user_id, $order->fresh()->bosta_tracking_number);
    }

    public function test_fulfillment_webhook_ignores_unlisted_statuses(): void
    {
        $order = $this->trackedOrder();
        $order->forceFill([
            'bosta_delivery_id' => 'ff:B12345',
            'bosta_tracking_number' => null,
        ])->save();

        $this->postJson(route('webhooks.bosta-fulfillment'), [
            'id' => 'B12345',
            'status' => 'delivery failed',
            'trackingNumber' => 'FF-99',
        ], $this->bostaHeaders())->assertOk();

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::PENDING, $fresh->status);
        $this->assertSame('FF-99', $fresh->bosta_tracking_number);
    }

    public function test_unclear_fulfillment_response_does_not_create_a_second_shipment(): void
    {
        config(['services.bosta.fulfillment_key' => 'boost-test']);
        Http::fake([
            'api-fulfillment.bosta.co/api/v1/inventory/products/*' => Http::response([
                'data' => ['skuCode' => 'TL-1', 'availableQuantity' => 9],
            ], 200),
            'api-fulfillment.bosta.co/api/v1/zones' => Http::response([
                'data' => [[
                    'cityId' => 'city-1',
                    'cityName' => 'Cairo',
                    'districts' => [[
                        'districtId' => 'dist-1',
                        'districtName' => 'Abdeen',
                    ]],
                ]],
            ], 200),
            'api-fulfillment.bosta.co/api/v1/orders' => Http::response('not-json', 200),
            'app.bosta.co/*' => Http::response([
                'data' => ['_id' => 'del-ship', 'trackingNumber' => '88001'],
            ], 200),
        ]);

        $order = $this->fulfillmentReadyOrder();
        app(BostaLogistics::class)->createForOrder($order->fresh(['orderItems.product', 'address', 'cities', 'payments']));

        $fresh = $order->fresh();
        $this->assertNull($fresh->bosta_delivery_id);
        $this->assertNull($fresh->bosta_tracking_number);
        $this->assertStringContainsString('unclear', (string) $fresh->bosta_error);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/deliveries'));
    }

    public function test_unmatched_area_does_not_guess_a_district_or_ship(): void
    {
        config(['services.bosta.fulfillment_key' => 'boost-test']);

        foreach (['Zamalek', ''] as $index => $area) {
            $this->fakeBosta([
                'api-fulfillment.bosta.co/api/v1/inventory/products/*' => Http::response([
                    'data' => ['skuCode' => 'TL-1', 'availableQuantity' => 9],
                ], 200),
                'api-fulfillment.bosta.co/api/v1/zones' => Http::response([
                    'data' => [[
                        'cityId' => 'city-1',
                        'cityName' => 'Cairo',
                        'districts' => [[
                            'districtId' => 'dist-1',
                            'districtName' => 'Abdeen',
                            'dropOffAvailability' => true,
                        ]],
                    ]],
                ], 200),
                'app.bosta.co/*' => Http::response([
                    'data' => ['_id' => 'del-ship-'.$index, 'trackingNumber' => '8800'.$index],
                ], 200),
            ]);
            Cache::forget('bosta.ff.zones');

            $order = $this->fulfillmentReadyOrder($area);
            app(BostaLogistics::class)->createForOrder($order->fresh(['orderItems.product', 'address', 'cities', 'payments']));

            $fresh = $order->fresh();
            $this->assertSame('8800'.$index, $fresh->bosta_tracking_number);
            $this->assertSame('del-ship-'.$index, $fresh->bosta_delivery_id);
            $this->assertNull($fresh->bosta_error);
            Http::assertNotSent(fn ($request) => str_contains($request->url(), '/orders') && $request->method() === 'POST');
            Http::assertSent(function ($request) {
                if (! str_contains($request->url(), '/deliveries') || $request->method() !== 'POST') {
                    return false;
                }

                $dropOff = $request->data()['dropOffAddress'] ?? [];

                return ($dropOff['city'] ?? null) === 'Cairo'
                    && ($dropOff['firstLine'] ?? null) === '12 Nile St'
                    && ! array_key_exists('districtId', $dropOff)
                    && ! array_key_exists('zoneId', $dropOff);
            });
        }
    }

    public function test_checkout_asks_for_an_area_that_matches_a_bosta_district(): void
    {
        config(['services.bosta.fulfillment_key' => 'boost-test']);
        Http::fake([
            'api-fulfillment.bosta.co/api/v1/zones' => Http::response([
                'data' => [[
                    'cityId' => 'city-1',
                    'cityName' => 'Cairo',
                    'districts' => [[
                        'districtId' => 'dist-1',
                        'districtName' => 'Abdeen',
                    ]],
                ]],
            ], 200),
        ]);

        $product = $this->makeProduct();
        $size = $this->makeSize($product, ['quantity' => 5]);
        $city = $this->makeCity(['name' => 'Cairo']);

        foreach ([null, 'HTD'] as $index => $area) {
            $user = User::factory()->create(['is_active' => 1, 'name' => 'Nour Gaser']);
            shoppingCart::create([
                'user_id' => $user->id,
                'products_id' => $product->id,
                'size_id' => $size->id,
                'quantity' => 1,
            ]);

            $this->actingAs($user)
                ->get(route('checkout.index'))
                ->assertOk()
                ->assertDontSee('name="country"', false)
                ->assertDontSee('id="country"', false);

            $payload = [
                'checkout_token' => 'tok-area-'.$index,
                'full_name' => 'Nour Gaser',
                'address_line1' => '12 Nile St',
                'city' => $city->id,
                'phone_number' => '01023973877',
                'payment_method' => 'cash',
            ];
            if ($area !== null) {
                $payload['country'] = $area;
            }

            $this->actingAs($user)
                ->withSession(['checkout_token' => 'tok-area-'.$index])
                ->post(route('checkout.order'), $payload)
                ->assertRedirect();

            $order = orders::query()->where('user_id', $user->id)->firstOrFail();
            $this->assertNull($order->address?->country);
        }

        $this->assertSame(2, orders::query()->count());
    }

    protected function makeAdmin(string $username = 'statusadmin'): Admin
    {
        return Admin::query()->create([
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => \App\Support\AdminAccess::roleId(\App\Support\AdminAccess::SUPER),
        ]);
    }
}
