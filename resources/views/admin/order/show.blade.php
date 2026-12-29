<x-admin.header />
<x-admin.aside />
<x-admin.navbar />

<main id="main">
    <div class="container-fluid">
        <div class="row pt-4">
            @php $isRtl = app()->getLocale() === 'ar'; @endphp
            <div class="pagetitle mb-3">
                <h1 class="mb-1">{{ __('orders.title') }}</h1>
                <x-admin.return-button :href="\App\Support\AdminListReturn::href('orders', 'order.list', $order->id)" />
            </div>
        </div>

        <div class="container" id="receipt">
            <div class="row">
                <div class="col-12 text-end d-flex gap-2 justify-content-end flex-wrap">
                    <a href="{{ route('order.invoice', $order->id) }}" class="btn btn-primary" target="_blank">
                        {{ __('pdf.download_invoice') }}
                    </a>
                    <button id="printButton" class="btn btn-secondary" onclick="printReceipt()">
                        {{ __('orders.print_receipt') }}
                    </button>
                </div>
            </div>

            <h1>{{ __('orders.order_details') }}</h1>
            <div class="card mb-3">
                <div class="card-header">
                    {{ __('orders.order_number') }} #{{ $order->id }}
                </div>
                <div class="card-body">
                    <p><strong>{{ __('orders.user') }}:</strong> {{ $order->user->name ?? $order->guestUser->name ?? 'N/A' }}</p>
                    <p><strong>{{ __('orders.city') }}:</strong> {{ $order->cities->name ?? 'N/A' }}</p>
                    <p><strong>{{ __('orders.delivery_fees') }}:</strong> {{ number_format($order->resolvedDeliveryFee(), 2) }} LE</p>
                    <p><strong>{{ __('orders.total_amount') }}:</strong> {{ $order->total_amount }} LE</p>
                    <p><strong>{{ __('orders.discount_code') }}:</strong> {{ $order->discountCodes->code ?? 'N/A' }}</p>
                    @if ($order->voucherDiscount() > 0)
                        <p><strong>{{ __('vouchers.line', ['name' => $order->voucher_name]) }}:</strong> - {{ number_format($order->voucherDiscount(), 2) }} LE</p>
                    @endif
                    <p><strong>{{ __('orders.date') }}:</strong> {{ $order->created_at->format('Y-m-d H:i') }}</p>
                    <p><strong>{{ __('orders.status') }}:</strong> {{ $order->status ?? 'Pending' }}</p>
                    @if ($order->bosta_tracking_number)
                        <p><strong>{{ __('orders.bosta_tracking') }}:</strong> {{ $order->bosta_tracking_number }}</p>
                    @endif
                    @if ($order->bosta_error)
                        <p class="bosta-admin-note"><strong>{{ __('orders.bosta_error') }}:</strong> {{ $order->bosta_error }}</p>
                    @endif
                </div>
            </div>

            <h2>{{ __('orders.address') }}</h2>
            <div class="card mb-3">
                <div class="card-body">
                    @if ($order->address)
                        <div class="mb-3">
                            <p><strong>{{ __('orders.address_line1') }}:</strong>
                                {{ $order->address->address_line1 ?? 'N/A' }}</p>
                            <p><strong>{{ __('orders.address_line2') }}:</strong>
                                {{ $order->address->address_line2 ?? 'N/A' }}</p>

                            <p><strong>{{ __('orders.phone') }}:</strong> {{ $order->address->phone_number ?? 'N/A' }}</p>
                            
                             <p><strong>{{ __('checkout.country') }}:</strong> {{ $order->address->country ?? 'N/A' }}
                            </p>
                        </div>
                    @else
                        <p><strong>{{ __('orders.address') }}:</strong> N/A</p>
                    @endif
                </div>
            </div>


            <h2>{{ __('orders.order_items') }}</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('orders.product') }}</th>
                        <th>{{ __('orders.size') }}</th>
                        <th>{{ __('orders.quantity') }}</th>
                        <th>{{ __('orders.price') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->orderItems as $item)
                        <tr>
                            <td>{{ $item->products_id  }}</td>
                            <td>
                                {{ $item->product->name ?? 'N/A' }}
                                @if ($code = $item->skuWithSize())
                                    <div class="small text-muted">{{ $code }}</div>
                                @endif
                            </td>
                            <td>{{ $item->size ?? 'N/A' }}</td>
                            <td>{{ $item->quantity ?? 0 }}</td>
                            <td>
                 
                                    {{ number_format(($item->quantity ?? 1) > 0 ? $item->price / $item->quantity : $item->price, 2) }} LE
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">{{ __('orders.no_items') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <h2>{{ __('orders.payments') }}</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('orders.method') }}</th>
                        <th>{{ __('orders.amount') }}</th>
                        <th>{{ __('orders.date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->payments as $payment)
                        <tr>
                            <td>{{ $payment->id }}</td>
                            <td>{{ ['cash' => __('orders.method_cash'), 'instapay' => __('orders.method_instapay')][$payment->payment_method] ?? $payment->payment_method }}</td>
                            <td>{{ $payment->amount }} LE</td>
                            <td>{{ $payment->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">{{ __('orders.no_payments') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Status Update --}}
            <form action="{{ route('order.changeStatus', $order->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label for="status">{{ __('orders.change_status') }}</label>
                    @php $currentStatus = \App\Support\OrderStatus::normalize($order->status); @endphp
                    <select name="status" class="form-control">
                        @foreach (\App\Support\OrderStatus::all() as $option)
                            <option value="{{ $option }}" @selected($currentStatus === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('orders.update') }}</button>
            </form>
        </div>
    </div>
</main>

{{-- Print Styles --}}
<style>
    @media print {

        #navbar,
        #sidebar,
        #printButton,
        form,
        .btn,
        .bosta-admin-note {
            display: none;
        }

        #receipt,
        #receipt * {
            visibility: visible;
        }

        #receipt {
            position: absolute;
            top: 10%;
            left: 10%;
            width: 100%;
        }
    }
</style>

{{-- Print Logic --}}
<script>
    function printReceipt() {
        window.print();
    }
</script>

<x-admin.footer />