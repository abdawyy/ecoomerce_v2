<?php

namespace App\Http\Controllers;

use App\Models\orders;
use App\Services\BostaFulfillmentService;
use App\Services\OrderStatusNotifier;
use App\Support\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BostaFulfillmentWebhookController extends Controller
{
    public function __invoke(Request $request, OrderStatusNotifier $notifier)
    {
        if (! $this->authorized($request)) {
            return response()->json(['ok' => false], 401);
        }

        try {
            $this->handle($request, $notifier);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true]);
    }

    protected function authorized(Request $request): bool
    {
        $expected = (string) config('services.bosta.webhook_token');
        if ($expected === '') {
            return true;
        }

        $given = (string) $request->query('token', $request->header('X-Bosta-Token', ''));
        if (strlen($expected) !== strlen($given)) {
            return false;
        }

        return hash_equals($expected, $given);
    }

    protected function handle(Request $request, OrderStatusNotifier $notifier): void
    {
        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || $payload === []) {
            return;
        }

        $reference = (string) ($payload['uniqueOrderReference'] ?? $payload['orderAlias'] ?? '');
        $order = null;
        if (ctype_digit($reference)) {
            $order = orders::query()->whereKey((int) $reference)->first();
        }
        if (! $order && isset($payload['id'])) {
            $order = orders::query()
                ->where('bosta_delivery_id', BostaFulfillmentService::ID_PREFIX.$payload['id'])
                ->orWhere('bosta_delivery_id', (string) $payload['id'])
                ->first();
        }
        if (! $order) {
            Log::warning('Bosta fulfillment webhook order was not found.');

            return;
        }

        $tracking = (string) ($payload['trackingNumber'] ?? '');
        if ($tracking !== '') {
            $order->forceFill(['bosta_tracking_number' => $tracking])->save();
        }

        $target = $this->statusFor($payload['status'] ?? null);
        if ($target === null) {
            return;
        }

        $from = OrderStatus::normalize($order->status);
        if ($from === OrderStatus::CANCELLED) {
            return;
        }
        if ($target === OrderStatus::OUT_FOR_DELIVERY && $from === OrderStatus::COMPLETED) {
            return;
        }

        $order->transitionTo($target);
        $to = OrderStatus::normalize($order->fresh()->status);
        $notifier->notify($order, $from, $to);
    }

    protected function statusFor(mixed $status): ?string
    {
        $value = strtolower(str_replace(['-', '_'], ' ', trim((string) $status)));

        if (str_contains($value, 'complete') || (str_contains($value, 'deliver') && ! str_contains($value, 'out'))) {
            return OrderStatus::COMPLETED;
        }

        if (str_contains($value, 'out for delivery') || str_contains($value, 'dispatch') || str_contains($value, 'transit')) {
            return OrderStatus::OUT_FOR_DELIVERY;
        }

        return null;
    }
}
