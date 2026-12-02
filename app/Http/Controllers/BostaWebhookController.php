<?php

namespace App\Http\Controllers;

use App\Models\orders;
use App\Services\OrderStatusNotifier;
use App\Support\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BostaWebhookController extends Controller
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
            Log::warning('Bosta webhook payload is not usable JSON.');

            return;
        }

        $state = $payload['state'] ?? null;
        $reference = $payload['businessReference'] ?? null;
        if ($reference === null || $reference === '' || $state === null || $state === '') {
            Log::warning('Bosta webhook is missing the order reference or state.');

            return;
        }

        $target = $this->statusFor($state);
        if ($target === null) {
            Log::info('Bosta webhook state was ignored.', ['state' => $state]);

            return;
        }

        $order = orders::query()->whereKey($reference)->first();
        if (! $order) {
            Log::warning('Bosta webhook order was not found.', ['reference' => $reference]);

            return;
        }

        $tracking = (string) ($payload['trackingNumber'] ?? '');
        if (! filled($order->bosta_tracking_number) || $tracking !== (string) $order->bosta_tracking_number) {
            Log::warning('Bosta webhook tracking number does not match the order.', [
                'order_id' => $order->id,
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
        $result = $notifier->notify($order, $from, $to);

        if (in_array($result, [OrderStatusNotifier::MISSING_EMAIL, OrderStatusNotifier::FAILED], true)) {
            Log::error('Bosta webhook status email was not sent.', [
                'order_id' => $order->id,
                'result' => $result,
            ]);
        }
    }

    protected function statusFor(mixed $state): ?string
    {
        if (is_array($state) || ! is_numeric($state)) {
            return null;
        }

        return match ((int) $state) {
            41 => OrderStatus::OUT_FOR_DELIVERY,
            45 => OrderStatus::COMPLETED,
            default => null,
        };
    }
}
