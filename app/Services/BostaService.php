<?php

namespace App\Services;

use App\Models\orders;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BostaService
{
    public function createForOrder(orders $order): void
    {
        try {
            $this->performCreate($order);
        } catch (\Throwable $e) {
            report($e);
            $this->safeRemember($order, 'Bosta is unavailable. The shipment was not created.');
        }
    }

    public function terminate(orders $order): void
    {
        try {
            $this->performTerminate($order);
        } catch (\Throwable $e) {
            report($e);
            $this->safeRemember($order, 'Bosta is unavailable. The shipment was not cancelled.');
        }
    }

    protected function performCreate(orders $order): void
    {
        if (! $this->columnsReady()) {
            Log::warning('Bosta columns are missing. The shipment was not created.', ['order_id' => $order->id]);

            return;
        }

        $order->refresh();

        if (filled($order->bosta_tracking_number)) {
            return;
        }

        $key = $this->apiKey();
        if ($key === '') {
            $this->rememberError($order, 'Bosta API key is not configured.');

            return;
        }

        $order->loadMissing(['orderItems.product', 'user', 'guestUser', 'address', 'cities', 'payments']);
        $payload = $this->payload($order);

        try {
            $response = $this->client($key)->post($this->endpoint('/deliveries'), $payload);
        } catch (\Throwable $e) {
            Log::warning('Bosta create request failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $this->rememberError($order, 'Bosta is unavailable. The shipment was not created.');

            return;
        }

        if ($this->isOutage($response)) {
            $this->rememberError($order, 'Bosta is unavailable (HTTP '.$response->status().'). The shipment was not created.');

            return;
        }

        if (! $response->successful()) {
            $this->rememberError($order, $this->rejectedMessage('shipment', $response));

            return;
        }

        $json = $response->json();
        if (! is_array($json)) {
            $this->rememberError($order, 'Bosta returned an unreadable response. The shipment was not created.');

            return;
        }

        [$deliveryId, $tracking] = $this->identifiers($json);
        if ($tracking === null) {
            $this->rememberError($order, 'Bosta returned an unreadable response. The shipment was not created.');

            return;
        }

        $order->forceFill([
            'bosta_delivery_id' => $deliveryId,
            'bosta_tracking_number' => $tracking,
            'bosta_error' => null,
        ])->save();
    }

    protected function performTerminate(orders $order): void
    {
        if (! $this->columnsReady()) {
            Log::warning('Bosta columns are missing. The shipment was not cancelled.', ['order_id' => $order->id]);

            return;
        }

        $order->refresh();

        if (! filled($order->bosta_delivery_id) || str_starts_with((string) $order->bosta_delivery_id, 'ff:')) {
            return;
        }

        $key = $this->apiKey();
        if ($key === '') {
            $this->rememberError($order, 'Bosta API key is not configured.');

            return;
        }

        $url = $this->endpoint('/deliveries/business/'.rawurlencode((string) $order->bosta_delivery_id).'/terminate');

        try {
            $response = $this->client($key)->delete($url);
        } catch (\Throwable $e) {
            Log::warning('Bosta terminate request failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $this->rememberError($order, 'Bosta is unavailable. The shipment was not cancelled.');

            return;
        }

        if ($response->successful() || $this->alreadyTerminated($response)) {
            $this->clearError($order);

            return;
        }

        if ($this->isOutage($response)) {
            $this->rememberError($order, 'Bosta is unavailable (HTTP '.$response->status().'). The shipment was not cancelled.');

            return;
        }

        $this->rememberError($order, $this->rejectedMessage('cancellation', $response));
    }

    protected function payload(orders $order): array
    {
        $lines = $this->packageLines($order);
        $notes = $lines === [] ? 'Order '.$order->id : implode(', ', $lines);
        $description = mb_strlen($notes) > 500 ? mb_substr($notes, 0, 497).'...' : $notes;
        $name = trim((string) ($order->user?->name ?? $order->guestUser?->name ?? ''));
        if ($name === '') {
            $name = 'Customer';
        }
        $parts = preg_split('/\s+/', $name, 2) ?: [];
        $first = $parts[0] ?? 'Customer';
        $last = $parts[1] ?? $first;
        $city = trim((string) ($order->cities?->name ?? ''));
        if ($city === '' && $order->address) {
            $city = trim($order->address->cityName());
        }

        $dropOff = array_filter([
            'city' => $city,
            'firstLine' => trim((string) ($order->address?->address_line1 ?? '')),
            'secondLine' => trim((string) ($order->address?->address_line2 ?? '')),
        ], fn ($value) => $value !== '');

        $receiver = array_filter([
            'firstName' => $first,
            'lastName' => $last,
            'phone' => trim((string) ($order->address?->phone_number ?? '')),
            'email' => $order->user?->email ?? $order->guestUser?->email,
        ], fn ($value) => $value !== null && $value !== '');

        $payload = [
            'type' => 10,
            'cod' => $this->codAmount($order),
            'businessReference' => (string) $order->id,
            'notes' => $notes,
            'webhookUrl' => route('webhooks.bosta'),
            'receiver' => $receiver,
            'dropOffAddress' => $dropOff,
            'specs' => [
                'packageType' => 'Parcel',
                'size' => 'SMALL',
                'packageDetails' => [
                    'itemsCount' => max(1, (int) $order->orderItems->sum('quantity')),
                    'description' => $description,
                ],
            ],
        ];

        $token = (string) config('services.bosta.webhook_token');
        if ($token !== '') {
            $payload['webhookCustomHeaders'] = [
                'X-Bosta-Token' => $token,
            ];
        }

        return $payload;
    }

    protected function packageLines(orders $order): array
    {
        $lines = [];

        foreach ($order->orderItems as $item) {
            $code = $item->skuWithSize();
            if ($code === '') {
                $size = preg_replace('/\s+/', '', trim((string) $item->size));
                $code = 'P'.$item->products_id.'-'.(($size === null || $size === '') ? 'NA' : $size);
            }
            $lines[] = $code.' x'.max(1, (int) $item->quantity);
        }

        return $lines;
    }

    protected function codAmount(orders $order): float
    {
        $method = (string) ($order->payments->sortByDesc('id')->first()?->payment_method ?? 'cash');

        return $method === 'instapay' ? 0.0 : (float) $order->total_amount;
    }

    protected function identifiers(array $json): array
    {
        $id = data_get($json, 'data._id') ?? data_get($json, '_id') ?? data_get($json, 'data.id');
        $tracking = data_get($json, 'data.trackingNumber') ?? data_get($json, 'trackingNumber');

        return [
            ($id !== null && $id !== '') ? (string) $id : null,
            ($tracking !== null && $tracking !== '') ? (string) $tracking : null,
        ];
    }

    protected function client(string $key)
    {
        return Http::timeout(8)
            ->connectTimeout(8)
            ->acceptJson()
            ->withHeaders([
                'Authorization' => $key,
            ]);
    }

    protected function endpoint(string $path): string
    {
        return $this->baseUrl().'/'.ltrim($path, '/');
    }

    protected function baseUrl(): string
    {
        $base = rtrim((string) config('services.bosta.base_url'), '/');
        if ($base === '') {
            $base = 'https://app.bosta.co/api/v2';
        }
        if (! str_ends_with($base, '/api/v2')) {
            $base .= '/api/v2';
        }

        return $base;
    }

    protected function apiKey(): string
    {
        return trim((string) config('services.bosta.key'));
    }

    protected function columnsReady(): bool
    {
        return Schema::hasTable('orders')
            && Schema::hasColumn('orders', 'bosta_delivery_id')
            && Schema::hasColumn('orders', 'bosta_tracking_number')
            && Schema::hasColumn('orders', 'bosta_error');
    }

    protected function isOutage(Response $response): bool
    {
        return $response->status() === 429 || $response->serverError();
    }

    protected function alreadyTerminated(Response $response): bool
    {
        $body = strtolower($response->body());

        return str_contains($body, 'already')
            && (str_contains($body, 'terminat') || str_contains($body, 'cancel'));
    }

    protected function rejectedMessage(string $action, Response $response): string
    {
        $message = 'Bosta rejected the '.$action.' (HTTP '.$response->status().').';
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
