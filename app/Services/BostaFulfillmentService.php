<?php

namespace App\Services;

use App\Models\orders;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BostaFulfillmentService
{
    public const ID_PREFIX = 'ff:';

    public const OUTCOME_CREATED = 'created';

    public const OUTCOME_REJECTED = 'rejected';

    public const OUTCOME_UNCERTAIN = 'uncertain';

    public const OUTCOME_AREA = 'area';

    protected ?string $zoneProblem = null;

    public function canFulfill(orders $order): bool
    {
        if ($this->apiKey() === '' || ! $this->columnsReady()) {
            return false;
        }

        $order->loadMissing('orderItems.product');
        if ($order->orderItems->isEmpty()) {
            return false;
        }

        foreach ($order->orderItems as $item) {
            $sku = $item->skuWithSize();
            if ($sku === '') {
                return false;
            }

            $product = $this->productBySku($sku);
            $available = (int) data_get($product, 'availableQuantity', 0);
            if ($product === null || $available < max(1, (int) $item->quantity)) {
                return false;
            }
        }

        return true;
    }

    public function createForOrder(orders $order): string
    {
        try {
            return $this->performCreate($order);
        } catch (\Throwable $e) {
            report($e);
            $this->safeRemember($order, 'Bosta fulfillment result is unclear. A second shipment was not created.');

            return self::OUTCOME_UNCERTAIN;
        }
    }

    public function cancel(orders $order): void
    {
        try {
            $this->performCancel($order);
        } catch (\Throwable $e) {
            report($e);
            $this->safeRemember($order, 'Bosta fulfillment is unavailable. The order was not cancelled.');
        }
    }

    public static function fulfillmentId(?string $stored): ?string
    {
        $stored = (string) $stored;
        if (! str_starts_with($stored, self::ID_PREFIX)) {
            return null;
        }

        $id = substr($stored, strlen(self::ID_PREFIX));

        return $id !== '' ? $id : null;
    }

    protected function performCreate(orders $order): string
    {
        if (! $this->columnsReady() || $this->apiKey() === '') {
            return self::OUTCOME_REJECTED;
        }

        $order->refresh();
        if (filled($order->bosta_delivery_id) || filled($order->bosta_tracking_number)) {
            return self::OUTCOME_CREATED;
        }

        $order->loadMissing(['orderItems.product', 'user', 'guestUser', 'address', 'cities', 'payments']);
        $payload = $this->payload($order);
        if ($payload === null) {
            if ($this->zoneProblem === 'area') {
                $this->rememberError($order, 'The area does not match a Bosta district. Correct the area before fulfillment.');

                return self::OUTCOME_AREA;
            }

            $this->rememberError($order, 'Bosta fulfillment address or items are incomplete.');

            return self::OUTCOME_REJECTED;
        }

        try {
            $response = $this->client()->post($this->endpoint('/orders'), $payload);
        } catch (\Throwable $e) {
            Log::warning('Bosta fulfillment create failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $this->rememberError($order, 'Bosta fulfillment result is unclear. A second shipment was not created.');

            return self::OUTCOME_UNCERTAIN;
        }

        if ($response->status() === 429 || $response->serverError()) {
            $this->rememberError($order, 'Bosta fulfillment result is unclear. A second shipment was not created.');

            return self::OUTCOME_UNCERTAIN;
        }

        if (! $response->successful()) {
            $this->rememberError($order, $this->rejectedMessage($response));

            return self::OUTCOME_REJECTED;
        }

        $id = data_get($response->json(), 'data.order.id') ?? data_get($response->json(), 'data.id');
        if ($id === null || $id === '') {
            $this->rememberError($order, 'Bosta fulfillment result is unclear. A second shipment was not created.');

            return self::OUTCOME_UNCERTAIN;
        }

        $order->forceFill([
            'bosta_delivery_id' => self::ID_PREFIX.$id,
            'bosta_error' => null,
        ])->save();

        return self::OUTCOME_CREATED;
    }

    protected function performCancel(orders $order): void
    {
        if (! $this->columnsReady()) {
            return;
        }

        $order->refresh();
        $id = self::fulfillmentId($order->bosta_delivery_id);
        if ($id === null || $this->apiKey() === '') {
            return;
        }

        try {
            $response = $this->client()->put($this->endpoint('/orders/'.rawurlencode($id).'/cancel'));
        } catch (\Throwable $e) {
            Log::warning('Bosta fulfillment cancel failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $this->rememberError($order, 'Bosta fulfillment is unavailable. The order was not cancelled.');

            return;
        }

        if ($response->successful() || $response->status() === 404) {
            $this->clearError($order);

            return;
        }

        $this->rememberError($order, $this->rejectedMessage($response));
    }

    protected function payload(orders $order): ?array
    {
        $items = [];
        $this->zoneProblem = null;
        foreach ($order->orderItems as $item) {
            $sku = $item->skuWithSize();
            if ($sku === '') {
                return null;
            }
            $items[] = [
                'skuCode' => $sku,
                'quantity' => max(1, (int) $item->quantity),
                'price' => (float) $item->price,
            ];
        }

        $zone = $this->resolveZone($order);
        if ($zone === null || $items === []) {
            return null;
        }

        $name = trim((string) ($order->user?->name ?? $order->guestUser?->name ?? 'Customer')) ?: 'Customer';
        $first = preg_split('/\s+/', $name, 2)[0] ?? 'Customer';
        $phone = trim((string) ($order->address?->phone_number ?? ''));
        $method = (string) ($order->payments->sortByDesc('id')->first()?->payment_method ?? 'cash');
        $cod = $method === 'instapay' ? '0' : (string) (int) round((float) $order->total_amount);
        $token = (string) config('services.bosta.webhook_token');
        $payload = [
            'orderAlias' => 'order-'.$order->id,
            'uniqueOrderReference' => (string) $order->id,
            'type' => 'FORWARD',
            'items' => $items,
            'customer' => array_filter([
                'firstName' => $first,
                'mobile' => $phone,
            ]),
            'shippingAddress' => [
                'firstLine' => trim((string) ($order->address?->address_line1 ?? '')) ?: 'Address',
                'cityName' => $zone['cityName'],
                'cityId' => $zone['cityId'],
                'districtId' => $zone['districtId'],
            ],
            'shipment' => [
                'codAmount' => $cod,
                'note' => 'Order '.$order->id,
                'allowToOpenPackage' => false,
            ],
            'externalPlatform' => [
                'platform' => 'custom_api',
                'webhookUrl' => route('webhooks.bosta-fulfillment'),
            ],
        ];
        if ($token !== '') {
            $payload['webhookCustomHeaders'] = [
                'X-Bosta-Token' => $token,
            ];
        }

        return $payload;
    }

    public function areaCorrectionMessage(string $cityName, string $area): ?string
    {
        if ($this->apiKey() === '') {
            return null;
        }

        $zones = $this->zones();
        if ($zones === []) {
            return null;
        }

        $city = $this->matchCity($zones, $cityName);
        if ($city === null || $this->matchDistrict($city, $area) !== null) {
            return null;
        }

        return __('checkout.area_mismatch');
    }

    protected function resolveZone(orders $order): ?array
    {
        $this->zoneProblem = 'missing';
        $cityName = trim((string) ($order->cities?->name ?? ''));
        if ($cityName === '' && $order->address) {
            $cityName = trim((string) $order->address->cityName());
        }
        if ($cityName === '') {
            return null;
        }

        $match = $this->matchCity($this->zones(), $cityName);
        if (! is_array($match)) {
            return null;
        }

        $picked = $this->matchDistrict($match, trim((string) ($order->address?->country ?? '')));
        if ($picked === null) {
            $this->zoneProblem = 'area';

            return null;
        }

        $this->zoneProblem = null;

        return [
            'cityName' => (string) ($match['cityName'] ?? $cityName),
            'cityId' => (string) ($match['cityId'] ?? ''),
            'districtId' => (string) $picked['districtId'],
        ];
    }

    protected function matchCity(array $zones, string $cityName): ?array
    {
        $needle = strtolower(trim($cityName));
        if ($needle === '') {
            return null;
        }

        foreach ($zones as $city) {
            if (! is_array($city)) {
                continue;
            }
            $names = [
                strtolower((string) ($city['cityName'] ?? '')),
                strtolower((string) ($city['cityOtherName'] ?? '')),
            ];
            if (in_array($needle, $names, true)) {
                return $city;
            }
        }

        return null;
    }

    protected function matchDistrict(array $city, string $area): ?array
    {
        $needle = strtolower(trim($area));
        if ($needle === '') {
            return null;
        }

        foreach ($city['districts'] ?? [] as $district) {
            if (! is_array($district) || empty($district['districtId'])) {
                continue;
            }
            $labels = [
                strtolower((string) ($district['districtName'] ?? '')),
                strtolower((string) ($district['districtOtherName'] ?? '')),
                strtolower((string) ($district['zoneName'] ?? '')),
            ];
            if (in_array($needle, $labels, true)) {
                return $district;
            }
        }

        return null;
    }

    protected function zones(): array
    {
        return Cache::remember('bosta.ff.zones', 86400, function () {
            try {
                $response = $this->client()->get($this->endpoint('/zones'));
            } catch (\Throwable) {
                return [];
            }
            $data = $response->json('data');

            return is_array($data) ? $data : [];
        });
    }

    protected function productBySku(string $sku): ?array
    {
        try {
            $response = $this->client()->get($this->endpoint('/inventory/products/'.rawurlencode($sku)));
        } catch (\Throwable) {
            return null;
        }
        if (! $response->successful()) {
            return null;
        }
        $data = $response->json('data');

        return is_array($data) ? $data : null;
    }

    protected function client()
    {
        return Http::timeout(8)
            ->connectTimeout(8)
            ->acceptJson()
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
            ]);
    }

    protected function endpoint(string $path): string
    {
        $base = rtrim((string) config('services.bosta.fulfillment_base_url'), '/');
        if ($base === '') {
            $base = 'https://api-fulfillment.bosta.co/api/v1';
        }

        return $base.'/'.ltrim($path, '/');
    }

    protected function apiKey(): string
    {
        return trim((string) config('services.bosta.fulfillment_key'));
    }

    protected function columnsReady(): bool
    {
        return Schema::hasTable('orders')
            && Schema::hasColumn('orders', 'bosta_delivery_id')
            && Schema::hasColumn('orders', 'bosta_tracking_number')
            && Schema::hasColumn('orders', 'bosta_error');
    }

    protected function rejectedMessage(Response $response): string
    {
        $message = 'Bosta fulfillment rejected the request (HTTP '.$response->status().').';
        $body = trim((string) preg_replace('/\s+/', ' ', $response->body()));
        if ($body !== '') {
            $message .= ' '.mb_substr($body, 0, 300);
        }

        return $message;
    }

    protected function rememberError(orders $order, string $message): void
    {
        $message = mb_substr(trim($message), 0, 1000);
        Log::warning($message, ['order_id' => $order->id]);
        if (! Schema::hasColumn('orders', 'bosta_error')) {
            return;
        }
        $order->forceFill(['bosta_error' => $message])->save();
    }

    protected function clearError(orders $order): void
    {
        if (! Schema::hasColumn('orders', 'bosta_error')) {
            return;
        }
        $order->forceFill(['bosta_error' => null])->save();
    }

    protected function safeRemember(orders $order, string $message): void
    {
        try {
            if ($this->columnsReady()) {
                $this->rememberError($order, $message);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
