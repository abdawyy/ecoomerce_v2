@php
    $payment = $order->payments->sortByDesc('id')->first();
    $method = (string) ($payment->payment_method ?? '');
    $methodLabel = match ($method) {
        'cash' => __('email.method_cash'),
        'instapay' => __('email.method_instapay'),
        default => $method,
    };
@endphp
@if ($method !== '')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 22px;background:#f6f1e8;">
    <tr>
        <td style="padding:14px 16px;font-family:Tahoma,Arial,sans-serif;">
            <p style="margin:0;font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:#8a8176;">{{ __('email.payment') }}</p>
            <p style="margin:4px 0 0;font-size:16px;line-height:1.4;color:#1b2740;"><strong>{{ $methodLabel }}</strong></p>
            @if (!empty($showNote) && $method === 'instapay')
                <p style="margin:8px 0 0;font-size:14px;line-height:1.6;color:#4a453f;">{{ __('email.instapay_whatsapp') }}</p>
            @endif
        </td>
    </tr>
</table>
@endif
