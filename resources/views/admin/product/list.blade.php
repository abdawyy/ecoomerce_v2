<x-admin.header />
<x-admin.aside />

<x-admin.navbar />

<main id="main">
    <div class="container">
        <div class="row pt-4">
            <div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h1 class="mb-0">{{ __('products.title') }}</h1>
                <x-admin.add-button :href="\App\Support\AdminListReturn::addUrl('products.edit', 'products')" :label="__('admin_sidebar.add_product')" />
            </div>

            <!-- Filter Card -->
            <div class="filter-card mb-4">
                <div class="filter-header">
                    <h5>{{ __('web.filter') }} Products</h5>
                </div>
                <div class="filter-body">
                    <form method="GET" action="{{ route('products.list') }}" class="row g-2">
                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Product..." value="{{ request('search') }}">
                        </div>

                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">All</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">{{ __('products.type') }}</label>
                            <select name="type_id" class="form-select">
                                <option value="">All</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" {{ request('type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">{{ __('products.season') }}</label>
                            <select name="season_id" class="form-select">
                                <option value="">All</option>
                                @foreach($seasons as $season)
                                    <option value="{{ $season->id }}" {{ request('season_id') == $season->id ? 'selected' : '' }}>{{ $season->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Color</label>
                            <select name="color" class="form-select">
                                <option value="">All</option>
                                @foreach($colors as $c)
                                    <option value="{{ $c }}" {{ request('color') == $c ? 'selected' : '' }}>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-1 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Min</label>
                            <input type="text" inputmode="decimal" data-amount name="min_price" class="form-control" placeholder="0" value="{{ \App\Support\AmountFormat::display(request('min_price')) }}">
                        </div>

                        <div class="col-lg-1 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Max</label>
                            <input type="text" inputmode="decimal" data-amount name="max_price" class="form-control" placeholder="10,000" value="{{ \App\Support\AmountFormat::display(request('max_price')) }}">
                        </div>

                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Stock</label>
                            <select name="stock_status" class="form-select">
                                <option value="">All</option>
                                <option value="in_stock" {{ request('stock_status') == 'in_stock' ? 'selected' : '' }}>In Stock</option>
                                <option value="out_of_stock" {{ request('stock_status') == 'out_of_stock' ? 'selected' : '' }}>Out Stock</option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">{{ __('table.status_highest') }}</label>
                            <select name="highest" class="form-select">
                                <option value="">All</option>
                                <option value="1" {{ request('highest') === '1' ? 'selected' : '' }}>{{ __('table.status_highest') }}</option>
                                <option value="0" {{ request('highest') === '0' ? 'selected' : '' }}>{{ __('table.status_normal') }}</option>
                            </select>
                            @if (request('highest') === '1')
                                <button type="submit" form="clear-highest-form" class="btn btn-clear mt-2 w-100">
                                    {{ __('products.clear_highest') }}
                                </button>
                            @endif
                        </div>

                        <div class="col-12">
                            <div class="filter-buttons">
                                <button type="submit" class="btn btn-apply">Apply</button>
                                <a href="{{ route('products.list') }}" class="btn btn-clear">Clear</a>
                            </div>
                        </div>
                    </form>
                    <form id="clear-highest-form"
                        method="POST"
                        action="{{ route('admin.products.clearHighest') }}"
                        data-admin-confirm-message="{{ __('products.confirm_clear_highest') }}">
                        @csrf
                    </form>
                </div>
            </div>

            <x-data-table :headers="$headers" :rows="$rows" :url="$url"/>

            <!-- Pagination links -->
            <div class="mt-4">
{{ $data->links('vendor.pagination.bootstrap-5') }}
            </div>
        </div>
    </div>
</main>

<x-admin.footer />
