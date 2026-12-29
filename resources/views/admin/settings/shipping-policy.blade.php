<x-admin.header />
<x-admin.aside />
<x-admin.navbar />

<main id="main">
    <div class="container">
        <div class="row pt-4">
            <div class="pagetitle mb-3">
                <h1 class="mb-1">{{ __('shipping_policy.title') }}</h1>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    @if (! $ready)
                        <div class="alert alert-warning mb-0">{{ __('shipping_policy.not_ready') }}</div>
                    @else
                        <p class="text-muted mb-1">{{ __('shipping_policy.intro') }}</p>
                        <p class="text-muted small mb-4">{{ __('shipping_policy.hint') }}</p>

                        <form action="{{ route('admin.settings.shippingPolicy.update') }}" method="POST">
                            @csrf
                            <div class="row g-4">
                                @foreach (['en' => 'ltr', 'ar' => 'rtl'] as $lang => $dir)
                                    <div class="col-12 col-lg-6">
                                        <div class="mb-3">
                                            <label for="shipping_policy_title_{{ $lang }}" class="form-label">{{ __('shipping_policy.title_'.$lang) }}</label>
                                            <input type="text" name="shipping_policy_title_{{ $lang }}" id="shipping_policy_title_{{ $lang }}" dir="{{ $dir }}" maxlength="255"
                                                   class="form-control @error('shipping_policy_title_'.$lang) is-invalid @enderror"
                                                   value="{{ old('shipping_policy_title_'.$lang, $settings->{'shipping_policy_title_'.$lang}) }}">
                                            @error('shipping_policy_title_'.$lang)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="mb-3">
                                            <label for="shipping_policy_body_{{ $lang }}" class="form-label">{{ __('shipping_policy.body_'.$lang) }}</label>
                                            <textarea name="shipping_policy_body_{{ $lang }}" id="shipping_policy_body_{{ $lang }}" dir="{{ $dir }}" rows="20"
                                                      class="form-control @error('shipping_policy_body_'.$lang) is-invalid @enderror">{{ old('shipping_policy_body_'.$lang, $settings->{'shipping_policy_body_'.$lang}) }}</textarea>
                                            @error('shipping_policy_body_'.$lang)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <button type="submit" class="btn btn-dark py-2 px-4">{{ __('shipping_policy.save') }}</button>
                                <button type="button" class="btn btn-outline-dark py-2 px-4" id="shipping-policy-restore">{{ __('shipping_policy.restore') }}</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    document.getElementById('shipping-policy-restore')?.addEventListener('click', function () {
        const defaults = @json(config('shipping_policy.defaults'));
        Object.keys(defaults).forEach(function (id) {
            const field = document.getElementById(id);
            if (field) field.value = defaults[id];
        });
    });
</script>

<x-admin.footer />
