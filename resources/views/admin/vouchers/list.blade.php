<x-admin.header />
<x-admin.aside />
<x-admin.navbar />

<main id="main">
    <div class="container">
        <div class="row pt-4">
            <div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h1 class="mb-0">{{ __('vouchers.title') }}</h1>
                @if ($ready)
                    <x-admin.add-button :href="\App\Support\AdminListReturn::addUrl('vouchers.edit', 'vouchers')" :label="__('vouchers.add')" />
                @endif
            </div>

            <x-admin.discount-tabs />

            @if (! $ready)
                <div class="alert alert-warning">{{ __('vouchers.not_ready') }}</div>
            @else
                <p class="text-muted small mb-3">{{ __('vouchers.intro') }}</p>

                <div class="filter-card mb-4">
                    <div class="filter-header">
                        <h5>{{ __('web.filter') }}</h5>
                    </div>
                    <div class="filter-body">
                        <form method="GET" class="row g-2">
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label" for="voucher-search">{{ __('vouchers.search') }}</label>
                                <input type="text" name="search" id="voucher-search" class="form-control" placeholder="{{ __('vouchers.search_placeholder') }}" value="{{ is_string(request('search')) ? request('search') : '' }}">
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <label class="form-label" for="voucher-min">{{ __('vouchers.min_amount') }}</label>
                                <input type="text" inputmode="decimal" data-amount name="min_amount" id="voucher-min" class="form-control" placeholder="0" value="{{ \App\Support\AmountFormat::display(request('min_amount')) }}">
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <label class="form-label" for="voucher-max">{{ __('vouchers.max_amount') }}</label>
                                <input type="text" inputmode="decimal" data-amount name="max_amount" id="voucher-max" class="form-control" placeholder="10,000" value="{{ \App\Support\AmountFormat::display(request('max_amount')) }}">
                            </div>
                            <div class="col-12">
                                <div class="filter-buttons">
                                    <button type="submit" class="btn-apply">{{ __('vouchers.apply') }}</button>
                                    <a href="{{ route('vouchers.list') }}" class="btn-clear">{{ __('vouchers.clear') }}</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <x-data-table :headers="$headers" :rows="$rows" :url="$url" />
            @endif
        </div>

        @if ($ready)
            <div class="mt-4">
                {{ $data->links('vendor.pagination.bootstrap-5') }}
            </div>
        @endif
    </div>
</main>

<x-admin.footer />
