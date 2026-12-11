<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container-fluid navbar-inner{{ request()->routeIs('home') ? ' home-rise' : '' }}">

        <div class="navbar-start">
            <button class="navbar-toggler border-0 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="{{ __('web.menu') }}">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
            <a href="#" class="storefront-icon-btn" data-bs-toggle="modal" data-bs-target="#searchModal" aria-label="{{ __('web.search') }}">
                <i class="fa-solid fa-magnifying-glass"></i>
            </a>
        </div>

        <a class="navbar-brand d-inline-flex align-items-center justify-content-center py-0" href="{{ route('home') }}">
            <x-branding.logo :link="false" style="width: auto; height: 120px; max-height: 120px; max-width: 320px; object-fit: contain;" />
        </a>

        <div class="d-flex align-items-center storefront-toolbar">
            <a href="{{ route('cart.index') }}" class="storefront-icon-btn storefront-cart-btn" aria-label="{{ __('web.footer_cart') }}">
                <svg class="storefront-cart-svg" xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .49.598l-1 5a.5.5 0 0 1-.465.401l-9.397.472L4.415 11H13a.5.5 0 0 1 0 1H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l.84 4.479 9.144-.459L13.89 4z"/>
                    <path d="M5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                </svg>
                <span class="badge-cart cart-count">{{ $cartCount ?? 0 }}</span>
            </a>

            @auth
                <div class="dropdown">
                    <a href="#" class="storefront-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('account.account_menu') }}">
                        <i class="fa-solid fa-user"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header small">{{ Auth::user()->name }}</li>
                        <li><a class="dropdown-item" href="{{ route('account.dashboard') }}">{{ __('account.dashboard') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('account.orders') }}">{{ __('account.orders') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('account.profile') }}">{{ __('account.profile') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item">{{ __('account.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="storefront-icon-btn d-none d-md-inline-flex" title="{{ __('account.login') }}">
                    <i class="fa-solid fa-user"></i>
                </a>
            @endauth

            <div class="dropdown">
                <a href="#" class="storefront-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('web.language') }}">
                    <i class="fa-solid fa-globe"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <a class="dropdown-item {{ app()->getLocale() == 'en' ? 'active' : '' }}" href="{{ url('/lang/en') }}" @if (app()->getLocale() == 'en') aria-current="true" @endif>EN</a>
                    </li>
                    <li>
                        <a class="dropdown-item {{ app()->getLocale() == 'ar' ? 'active' : '' }}" href="{{ url('/lang/ar') }}" @if (app()->getLocale() == 'ar') aria-current="true" @endif>AR</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold">{{ __('web.menu') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div class="d-flex flex-column gap-3">
            @auth
                <p class="text-muted small mb-2 fw-bold text-uppercase">{{ __('account.account_menu') }}</p>
                <div class="list-group list-group-flush ps-2 mb-3">
                    <a href="{{ route('account.dashboard') }}" class="list-group-item list-group-item-action border-0">{{ __('account.dashboard') }}</a>
                    <a href="{{ route('account.orders') }}" class="list-group-item list-group-item-action border-0">{{ __('account.orders') }}</a>
                    <a href="{{ route('account.profile') }}" class="list-group-item list-group-item-action border-0">{{ __('account.profile') }}</a>
                </div>
            @else
                <div class="d-flex gap-3 mb-3">
                    <a href="{{ route('login') }}" class="btn btn-dark btn-sm flex-fill">{{ __('account.login') }}</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-outline-dark btn-sm flex-fill">{{ __('account.register') }}</a>
                    @endif
                </div>
            @endauth
            @php
                $menuCategories = collect($categories ?? [])->sortBy(fn ($item) => mb_strtolower((string) $item->name))->values();
                $menuBrands = collect($types ?? [])->sortBy(fn ($item) => mb_strtolower((string) $item->name))->values();
            @endphp
            @if ($menuCategories->isNotEmpty())
                <div class="mobile-menu-group">
                    <p class="mobile-menu-label">{{ __('web.category') }}</p>
                    <div class="mobile-menu-links">
                        @foreach ($menuCategories as $category)
                            <a href="{{ route('product.List', ['id' => $category->id]) }}" class="mobile-menu-link">{{ $category->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($menuBrands->isNotEmpty())
                <div class="mobile-menu-group">
                    <p class="mobile-menu-label">{{ __('web.brand') }}</p>
                    <div class="mobile-menu-links">
                        @foreach ($menuBrands as $brand)
                            <a href="{{ route('product.List', ['type_id' => $brand->id]) }}" class="mobile-menu-link">{{ $brand->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="d-flex justify-content-center gap-3">
                <a href="{{ url('/lang/en') }}" class="text-decoration-none fw-bold {{ app()->getLocale() == 'en' ? 'text-dark' : 'text-muted' }}">EN</a>
                <span class="text-muted">|</span>
                <a href="{{ url('/lang/ar') }}" class="text-decoration-none fw-bold {{ app()->getLocale() == 'ar' ? 'text-dark' : 'text-muted' }}">AR</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade modal-search-overlay" id="searchModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-header border-0"><button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button></div>
            <div class="modal-body d-flex align-items-center">
                <form method="POST" action="{{ route('product.List') }}" class="container text-center">
                    @csrf
                    <input type="text" name="search" class="search-input-full" placeholder="{{ __('web.search_placeholder') }}" required autofocus>
                    <button type="submit" class="btn btn-outline-light mt-5 px-5 py-3 rounded-pill fw-bold text-uppercase">{{ __('web.search') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
