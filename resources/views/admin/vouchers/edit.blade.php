<x-admin.header />
<x-admin.aside />
<x-admin.navbar />

@php
    $isRtl = app()->getLocale() === 'ar';
    $hasOld = session()->hasOldInput();
    $hasCondition = $hasOld ? (bool) old('has_condition') : $voucher->min_order_amount !== null;
    $isActive = $hasOld ? (bool) old('is_active') : (bool) $voucher->is_active;
    $usesCode = $supportsCodes && ($hasOld ? old('mode') === 'code' : filled($voucher->code));
@endphp

<main id="main">
    <div class="container">
        <div class="row pt-4">
            <div class="pagetitle mb-3">
                <h1 class="mb-1">{{ $voucher->exists ? __('vouchers.edit') : __('vouchers.add') }}</h1>
                <x-admin.return-button :href="\App\Support\AdminListReturn::href('vouchers', 'vouchers.list', $voucher->id)" />
            </div>

            <x-admin.discount-tabs />

            <div class="card">
                <div class="card-body">
                    <form id="prevent" action="{{ route('vouchers.edit', $voucher->id) }}" method="POST" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
                        @csrf
                        <input type="hidden" name="return" value="{{ \App\Support\AdminListReturn::fieldValue('vouchers') }}">

                        <div class="row">
                            <div class="col-lg-6 col-12">
                                <div class="mb-3">
                                    <label for="name" class="form-label">{{ __('vouchers.name') }} <x-admin.required /></label>
                                    <input type="text" name="name" id="name" maxlength="255"
                                           class="form-control @error('name') is-invalid @enderror"
                                           value="{{ old('name', $voucher->name) }}" required>
                                    @error('name')<div class="text-danger">{{ $message }}</div>@enderror
                                    <p class="form-text mb-0">{{ __('vouchers.name_hint') }}</p>
                                </div>
                            </div>

                            <div class="col-lg-6 col-12">
                                <div class="mb-3">
                                    <label for="amount" class="form-label">{{ __('vouchers.amount') }} <x-admin.required /></label>
                                    <div class="input-group">
                                        <input type="text" inputmode="decimal" data-amount name="amount" id="amount" placeholder="1,000"
                                               class="form-control @error('amount') is-invalid @enderror"
                                               value="{{ \App\Support\AmountFormat::display(old('amount', $voucher->amount)) }}" required>
                                        <span class="input-group-text">LE</span>
                                    </div>
                                    @error('amount')<div class="text-danger">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            @if ($supportsCodes)
                                <div class="col-lg-6 col-12">
                                    <div class="mb-3">
                                        <span class="form-label d-block">{{ __('vouchers.mode') }}</span>
                                        <div class="d-flex flex-wrap gap-4 pt-1">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="mode" value="auto" id="mode-auto" @checked(! $usesCode)>
                                                <label class="form-check-label" for="mode-auto">{{ __('vouchers.mode_auto') }}</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="mode" value="code" id="mode-code" @checked($usesCode)>
                                                <label class="form-check-label" for="mode-code">{{ __('vouchers.mode_code') }}</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 col-12" id="voucher-code" @if (! $usesCode) hidden @endif>
                                    <div class="mb-3">
                                        <label for="code" class="form-label">{{ __('vouchers.code') }} <x-admin.required /></label>
                                        <input type="text" name="code" id="code" maxlength="50" dir="ltr"
                                               class="form-control text-uppercase @error('code') is-invalid @enderror"
                                               placeholder="{{ __('vouchers.code_placeholder') }}"
                                               value="{{ old('code', $voucher->code) }}"
                                               @required($usesCode) @disabled(! $usesCode)>
                                        @error('code')<div class="text-danger">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            @endif

                            <div class="col-lg-6 col-12">
                                <div class="mb-3">
                                    <label for="expiry_date" class="form-label">{{ __('vouchers.expiry_date') }}</label>
                                    <input type="date" name="expiry_date" id="expiry_date"
                                           class="form-control @error('expiry_date') is-invalid @enderror"
                                           value="{{ old('expiry_date', $voucher->expiry_date?->toDateString()) }}">
                                    @error('expiry_date')<div class="text-danger">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-lg-6 col-12">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="has_condition" value="1" id="has_condition" @checked($hasCondition)>
                                    <label class="form-check-label" for="has_condition">{{ __('vouchers.has_condition') }}</label>
                                </div>

                                <div class="mb-3" id="voucher-condition" @if (! $hasCondition) hidden @endif>
                                    <label for="min_order_amount" class="form-label">{{ __('vouchers.min_order_amount') }} <x-admin.required /></label>
                                    <div class="input-group">
                                        <input type="text" inputmode="decimal" data-amount name="min_order_amount" id="min_order_amount" placeholder="10,000"
                                               class="form-control @error('min_order_amount') is-invalid @enderror"
                                               value="{{ \App\Support\AmountFormat::display(old('min_order_amount', $voucher->min_order_amount)) }}"
                                               @required($hasCondition) @disabled(! $hasCondition)>
                                        <span class="input-group-text">LE</span>
                                    </div>
                                    @error('min_order_amount')<div class="text-danger">{{ $message }}</div>@enderror
                                    <p class="form-text mb-0">{{ __('vouchers.min_order_hint') }}</p>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked($isActive)>
                                    <label class="form-check-label" for="is_active">{{ __('vouchers.is_active') }}</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-{{ $isRtl ? 'end' : 'start' }}">
                                <button type="submit" class="btn btn-dark py-2 px-3">{{ __('vouchers.save') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<script data-voucher-form>
    (function () {
        function bind(toggle, boxId, inputId, triggers) {
            const box = document.getElementById(boxId);
            const input = document.getElementById(inputId);
            if (!toggle || !box || !input) return;
            triggers.forEach(function (trigger) {
                trigger.addEventListener('change', function () {
                    box.hidden = !toggle.checked;
                    input.disabled = !toggle.checked;
                    input.required = toggle.checked;
                });
            });
        }

        const condition = document.getElementById('has_condition');
        bind(condition, 'voucher-condition', 'min_order_amount', [condition]);
        bind(document.getElementById('mode-code'), 'voucher-code', 'code', document.querySelectorAll('input[name="mode"]'));
    })();
</script>
</main>

<x-admin.footer />
