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
        $given = (string) $request->header('X-Bosta-Token', '');

        if ($expected === '' || strlen($expected) !== strlen($given)) {
            return false;
        }

        return hash_equals($expected, $given);
    }

    protected function handle(Request $request, OrderStatusNotifier $notifier): void
    {
        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || $payload === []) {
            Log::warning('Bosta fulfillment webhook payload is not usable JSON.');

            return;
        }

        $id = trim((string) ($payload['id'] ?? ''));
        if ($id === '') {
            Log::warning('Bosta fulfillment webhook is missing the shipment id.');

            return;
        }

        $order = orders::query()
            ->where('bosta_delivery_id', BostaFulfillmentService::ID_PREFIX.$id)
            ->first();
        if (! $order) {
            Log::warning('Bosta fulfillment webhook order was not found.');

            return;
        }

        $reference = (string) ($payload['uniqueOrderReference'] ?? '');
        if ($reference !== '' && ctype_digit($reference) && (int) $reference !== (int) $order->id) {
            Log::warning('Bosta fulfillment webhook reference does not match the order.', [
                'order_id' => $order->id,
            ]);

            return;
        }

        $tracking = trim((string) ($payload['trackingNumber'] ?? ''));
        $stored = trim((string) $order->bosta_tracking_number);
        if ($stored !== '') {
            if ($tracking === '' || strlen($stored) !== strlen($tracking) || ! hash_equals($stored, $tracking)) {
                Log::warning('Bosta fulfillment webhook tracking number does not match the order.', [
                    'order_id' => $order->id,
                ]);

                return;
            }
        } elseif ($tracking === '') {
            Log::warning('Bosta fulfillment webhook is missing the tracking number.', [
                'order_id' => $order->id,
            ]);

            return;
        } else {
            $order->forceFill(['bosta_tracking_number' => $tracking])->save();
        }

        $target = $this->statusFor($payload['status'] ?? null);
        if ($target === null) {
            Log::info('Bosta fulfillment webhook status was ignored.', [
                'order_id' => $order->id,
                'status' => $payload['status'] ?? null,
            ]);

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
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return match ($value) {
            'out for delivery' => OrderStatus::OUT_FOR_DELIVERY,
            'delivered', 'completed' => OrderStatus::COMPLETED,
            default => null,
        };
    }
}
