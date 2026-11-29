@php
    $pageTitle = $listTitle.' | '.$branding->siteName();
    $keepPath = $id && ! request()->has('category_id');
    $filterUrlWithout = function (string $key, string $value) use ($id, $keepPath) {
        $params = request()->except(['page']);
        $current = collect((array) ($params[$key] ?? []))
            ->filter(fn ($item) => is_scalar($item) && trim((string) $item) !== '')
            ->map(fn ($item) => (string) $item)
            ->reject(fn ($item) => $item === $value)
            ->values()
            ->all();
        unset($params[$key]);
        if ($current !== []) {
            $params[$key] = $current;
        }
        if ($key !== 'category_id' && $keepPath) {
            $params = ['id' => $id] + $params;
        }

        return route('product.List', $params);
    };
    $activeFilters = collect();
    foreach ($selectedCategories ?? [] as $category) {
        $activeFilters->push([
            'label' => $category->name,
            'url' => $filterUrlWithout('category_id', (string) $category->id),
        ]);
    }
    if (($priceBands ?? []) === []) {
        if ($minPrice) {
            $activeFilters->push([
                'label' => __('web.min_price').': '.$minPrice,
                'url' => $filterUrlWithout('min_price', (string) $minPrice),
            ]);
        }
        if ($maxPrice) {
            $activeFilters->push([
                'label' => __('web.max_price').': '.$maxPrice,
                'url' => $filterUrlWithout('max_price', (string) $maxPrice),
            ]);
        }
    }
    foreach ($priceBands ?? [] as $band) {
        $activeFilters->push([
            'label' => $band['label'],
            'url' => $filterUrlWithout('price_band', (string) $band['id']),
        ]);
    }
    foreach ($typeIds ?? [] as $selectedTypeId) {
        $activeFilters->push([
            'label' => optional($types->firstWhere('id', (int) $selectedTypeId))->name,
            'url' => $filterUrlWithout('type_id', (string) $selectedTypeId),
        ]);
    }
    foreach ($seasonIds ?? [] as $selectedSeasonId) {
        $activeFilters->push([
            'label' => optional($seasons->firstWhere('id', (int) $selectedSeasonId))->name,
            'url' => $filterUrlWithout('season_id', (string) $selectedSeasonId),
        ]);
    }
    foreach ($colors ?? [] as $selectedColor) {
        $activeFilters->push([
            'label' => $selectedColor,
            'url' => $filterUrlWithout('color', (string) $selectedColor),
        ]);
    }
    foreach ($sizes ?? [] as $selectedSize) {
        $activeFilters->push([
            'label' => $selectedSize,
            'url' => $filterUrlWithout('size', (string) $selectedSize),
        ]);
    }
    foreach ($stockStatuses ?? [] as $selectedStock) {
        $activeFilters->push([
            'label' => $selectedStock === 'in_stock' ? __('web.in_stock') : __('web.out_of_stock'),
            'url' => $filterUrlWithout('stock_status', (string) $selectedStock),
        ]);
    }
    if ($onSale ?? false) {
        $activeFilters->push([
            'label' => __('web.on_sale'),
            'url' => $filterUrlWithout('on_sale', '1'),
        ]);
    }
    $filterSide = app()->getLocale() === 'ar' ? 'offcanvas-start' : 'offcanvas-end';
    $sortValue = in_array(($sort ?? 'newest'), ['newest', 'price_asc', 'price_desc'], true) ? ($sort ?? 'newest') : 'newest';
    $sortOptions = [
        'newest' => __('web.sort_newest'),
        'price_asc' => __('web.sort_price_asc'),
        'price_desc' => __('web.sort_price_desc'),
    ];
@endphp
<div id="plp-ajax-root" data-page-title="{{ $pageTitle }}">
    <h1 class="plp-title">{{ $listTitle }}</h1>
    <div class="plp-toolbar">
        <form method="GET" action="{{ $filterAction }}" class="plp-filter-bar d-none d-lg-flex">
            @if (request('sort') && request('sort') !== 'newest')
                <input type="hidden" name="sort" value="{{ request('sort') }}">
            @endif
            @if (request()->filled('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @include('product.partials.filters', ['mode' => 'bar', 'idPrefix' => 'd'])
        </form>

        <div class="plp-toolbar-side">
            <p class="plp-count">{{ __('web.products_count', ['count' => $data->total()]) }}</p>
            <span class="plp-toolbar-sep d-none d-md-inline" aria-hidden="true">|</span>
            <div class="plp-toolbar-actions">
            <form method="GET" action="{{ route('product.List', ($id && ! request()->has('category_id')) ? ['id' => $id] : []) }}" class="plp-sort-form">
                @foreach (request()->except('sort', 'page') as $key => $value)
                    @foreach ((array) $value as $item)
                        @if (is_scalar($item) && $item !== '')
                            <input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $item }}">
                        @endif
                    @endforeach
                @endforeach
                <label id="plp-sort-label" class="plp-sort-label mb-0">{{ __('web.sort_by') }}</label>
                <div class="dropdown">
                    <button type="button" class="plp-sort-toggle dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-labelledby="plp-sort-label">
                        <span class="plp-sort-current">{{ $sortOptions[$sortValue] }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end plp-sort-menu" aria-labelledby="plp-sort-label">
                        @foreach ($sortOptions as $value => $label)
                            <li>
                                <button type="submit" name="sort" value="{{ $value }}" class="plp-sort-option {{ $sortValue === $value ? 'is-selected' : '' }}" @if ($sortValue === $value) aria-current="true" @endif>{{ $label }}</button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </form>

            <button class="btn btn-dark btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileFilterPanel">
                <i class="fas fa-sliders-h me-2"></i>{{ __('web.filter') }}
            </button>
            </div>
        </div>
    </div>

    @if ($activeFilters->isNotEmpty())
        <div class="plp-active-filters">
            @foreach ($activeFilters as $filter)
                <a href="{{ $filter['url'] }}" class="plp-filter-chip">
                    {{ $filter['label'] }} <i class="bi bi-x"></i>
                </a>
            @endforeach
            <a href="{{ $clearUrl }}" class="plp-filter-chip">{{ __('web.clear_filters') }}</a>
        </div>
    @endif

    <div class="row g-3 g-md-4 plp-product-grid">
        @forelse ($data as $product)
            <div class="col-6 col-md-4 col-lg-3 mb-3">
                <x-web.product-card :product="$product" image-class="list-product-img" />
            </div>
        @empty
            <div class="col-12">
                <div class="plp-empty-state">
                    <p class="mb-3">{{ __('web.no_products_found') }}</p>
                    <a href="{{ $clearUrl }}" class="btn btn-dark">{{ __('web.clear_filters') }}</a>
                    <a href="{{ route('product.List') }}" class="btn btn-outline-dark ms-2">{{ __('web.browse_all_products') }}</a>
                </div>
            </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-5 plp-pagination">
        {!! $data->links('pagination::bootstrap-5') !!}
    </div>

    <div class="offcanvas {{ $filterSide }} plp-mobile-filter" tabindex="-1" id="mobileFilterPanel" aria-labelledby="mobileFilterLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="mobileFilterLabel">{{ __('web.filter') }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('guides.close') }}"></button>
        </div>
        <div class="offcanvas-body p-0">
            <form method="GET" action="{{ $filterAction }}" class="filter-form">
                @if (request('sort') && request('sort') !== 'newest')
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                @if (request()->filled('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                @include('product.partials.filters', ['mode' => 'stack', 'idPrefix' => 'm'])
                <div class="filter-buttons p-3 border-top">
                    <button type="submit" class="btn-filter apply">{{ __('web.filter') }}</button>
                    <a href="{{ $clearUrl }}" class="btn-filter clear">{{ __('web.clear_filters') }}</a>
                </div>
            </form>
        </div>
    </div>
</div>
