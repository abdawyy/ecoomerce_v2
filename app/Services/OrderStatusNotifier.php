<?php

namespace App\Services;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\orders;
use App\Support\OrderStatus;
use Illuminate\Support\Facades\Mail;

class OrderStatusNotifier
{
    public const UNCHANGED = 'unchanged';

    public const SENT = 'sent';

    public const MISSING_EMAIL = 'missing_email';

    public const FAILED = 'failed';

    public function notify(orders $order, string $from, string $to): string
    {
        if (OrderStatus::normalize($from) === OrderStatus::normalize($to)) {
            return self::UNCHANGED;
        }

        $order->load(['user:id,name,email', 'guestUser:id,name,email', 'payments']);
        $customerEmail = $order->user?->email ?? $order->guestUser?->email;

        if (! $customerEmail) {
            return self::MISSING_EMAIL;
        }

        try {
            Mail::to($customerEmail)->send(new OrderStatusUpdatedMail($order->fresh([
                'user:id,name,email',
                'guestUser:id,name,email',
                'payments',
            ])));
        } catch (\Throwable $e) {
            report($e);

            return self::FAILED;
        }

        return self::SENT;
    }
}
