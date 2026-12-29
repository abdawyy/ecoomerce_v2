@php
    $isRtl = app()->getLocale() === 'ar';
    $tabs = [
        [
            'route' => 'discountCodes.list',
            'label' => __('discount_codes.tab_codes'),
            'icon' => 'bi-tag',
            'active' => request()->routeIs('discountCodes.list'),
        ],
        [
            'route' => 'discountCodes.edit',
            'label' => __('discount_codes.tab_add'),
            'icon' => 'bi-plus-circle',
            'active' => request()->routeIs('discountCodes.edit'),
            'url' => \App\Support\AdminListReturn::addUrl('discountCodes.edit', 'discountCodes'),
        ],
        [
            'route' => 'vouchers.list',
            'label' => __('vouchers.title'),
            'icon' => 'bi-ticket-perforated',
            'active' => request()->routeIs('vouchers.*'),
        ],
        [
            'route' => 'discountCodes.freeShipping',
            'label' => __('discount_codes.tab_free_shipping'),
            'icon' => 'bi-truck',
            'active' => request()->routeIs('discountCodes.freeShipping'),
        ],
    ];
@endphp

<nav class="discount-tabs-wrap mb-4" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" aria-label="{{ __('admin_sidebar.discount_codes') }}">
    <ul class="nav discount-tabs">
        @foreach ($tabs as $tab)
            <li class="nav-item">
                <a class="nav-link {{ $tab['active'] ? 'active' : '' }}"
                   @if ($tab['active']) aria-current="page" @endif
                   href="{{ $tab['url'] ?? route($tab['route']) }}">
                    <i class="bi {{ $tab['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $tab['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
