<x-web.layout :title="__('checkout.too_many_title')">
    <section class="checkout-page pb-5 mb-5">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6 text-center">
                    <h1 class="h3 mb-3">{{ __('checkout.too_many_title') }}</h1>
                    <p class="text-muted mb-4">{{ $message }}</p>
                    <a href="{{ $backUrl }}" class="btn btn-dark px-4">{{ $backLabel }}</a>
                </div>
            </div>
        </div>
    </section>
</x-web.layout>
