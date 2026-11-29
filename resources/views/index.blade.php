<x-web.layout :seo="$seo ?? null">
@push('styles')
<style>
    .hero {
        min-height: 72vh;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: flex-end;
        border-radius: 0;
    }

    .hero-img,
    .category-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        max-width: none;
        max-height: none;
        object-position: center;
    }

    .hero-img {
        object-fit: cover;
    }

    .category-img {
        object-fit: contain;
        z-index: 1;
    }

    .category-img-fill {
        position: absolute;
        inset: -16%;
        background-size: cover;
        background-position: center;
        filter: blur(22px) saturate(1.08);
        transform: scale(1.12);
        pointer-events: none;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        width: 100%;
        padding: 7vh 1.5rem 4.25rem;
        border-radius: 0;
        text-align: center;
    }

    .hero-content .hero-cta {
        border-radius: 4px;
    }

    .section-title h2 {
        letter-spacing: -1px;
        color: var(--brand-black);
    }

    .category-box {
        height: auto;
        aspect-ratio: 4 / 3;
        min-height: 280px;
        border-radius: var(--radius-lg);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: flex-end;
        background: #111;
        transition: transform 0.5s ease;
        color: inherit;
    }

    .category-overlay {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: flex-start;
        background: linear-gradient(to top, rgba(0,0,0,0.84) 0%, rgba(0,0,0,0.58) 46%, rgba(0,0,0,0.4) 100%);
        width: 100%;
        height: 100%;
        padding: 40px;
        transition: padding 0.4s ease;
    }

    .category-overlay h3 {
        color: #fff !important;
        font-size: clamp(1.55rem, 2.4vw, 2.15rem);
        line-height: 1.25;
        text-shadow: 0 2px 16px rgba(0, 0, 0, 0.45);
    }

    .category-box:hover .category-overlay {
        padding-bottom: 50px;
    }

    .home-card-grid {
        display: grid;
        grid-template-columns: repeat(var(--home-card-count, 1), minmax(0, 1fr));
        gap: 1.75rem;
    }

    .home-card-grid .category-box {
        min-height: 0;
        height: auto;
        aspect-ratio: 3 / 4;
        border-radius: 4px;
        transition: none;
    }

    .home-card-grid .category-img {
        object-fit: cover;
        transition: transform 0.7s ease;
    }

    .home-card-grid .category-box:hover .category-img {
        transform: scale(1.045);
    }

    .home-card-grid .category-overlay {
        padding: clamp(1.1rem, 2vw, 1.75rem);
        background: linear-gradient(to top, rgba(21, 34, 56, 0.78) 0%, rgba(21, 34, 56, 0.28) 38%, rgba(21, 34, 56, 0) 58%);
    }

    .home-card-grid .category-box:hover .category-overlay {
        padding-bottom: clamp(1.1rem, 2vw, 1.75rem);
    }

    .home-card-grid .category-overlay h3 {
        font-family: var(--font-display);
        font-weight: 500;
        color: #F7EFE6 !important;
        font-size: clamp(1.15rem, 1.8vw, 1.85rem);
        line-height: 1.15;
        letter-spacing: 0.02em;
        text-shadow: none;
        margin-bottom: 0.65rem !important;
    }

    .home-card-grid .category-overlay h3::before {
        content: "";
        display: block;
        width: 2rem;
        height: 1px;
        margin-bottom: 0.7rem;
        background: #c4b08a;
    }

    .home-card-grid .home-card-cta {
        display: inline-block;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
        color: #F7EFE6;
        font-size: 0.68rem;
        font-weight: 600;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        white-space: nowrap;
        box-shadow: none;
    }

    .home-card-grid .home-card-cta::after {
        content: "";
        display: block;
        width: 0;
        height: 1px;
        margin-top: 0.35rem;
        background: #F7EFE6;
        transition: width 0.35s ease;
    }

    .home-card-grid .category-box:hover .home-card-cta::after {
        width: 100%;
    }

    @media (min-width: 768px) {
        .home-card-grid[data-count="5"],
        .home-card-grid[data-count="6"] {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }

        .home-card-grid[data-count="5"] .category-box,
        .home-card-grid[data-count="6"] .category-box {
            grid-column: span 2;
        }

        .home-card-grid[data-count="5"] .category-box:nth-child(4) {
            grid-column: 2 / span 2;
        }

        .home-card-grid[data-count="5"] .category-box:nth-child(5) {
            grid-column: 4 / span 2;
        }

        .home-card-grid .home-card-cta {
            opacity: 0;
            transform: translateY(6px);
            transition: opacity 0.35s ease, transform 0.35s ease;
        }

        .home-card-grid .category-box:hover .home-card-cta,
        .home-card-grid .category-box:focus-visible .home-card-cta {
            opacity: 1;
            transform: none;
        }

        .home-card-grid .category-box:hover .home-card-cta::after,
        .home-card-grid .category-box:focus-visible .home-card-cta::after {
            width: 100%;
        }
    }

    @media (max-width: 767.98px) {
        .home-card-grid,
        .home-card-grid[data-count="5"],
        .home-card-grid[data-count="6"] {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
        }

        .home-card-grid[data-count="1"] {
            grid-template-columns: 1fr;
        }

        .home-card-grid .category-box:last-child:nth-child(odd) {
            grid-column: 1 / -1;
            width: 100%;
            max-width: calc(50% - 0.425rem);
            justify-self: center;
        }

        .home-card-grid[data-count="1"] .category-box:last-child:nth-child(odd) {
            max-width: none;
        }

        .home-card-grid .category-overlay {
            padding: 0.95rem;
        }

        .home-card-grid .category-overlay h3 {
            font-size: clamp(1rem, 4.2vw, 1.35rem);
        }

        .home-card-grid .home-card-cta {
            opacity: 1;
            transform: none;
        }

        .home-card-grid .home-card-cta::after {
            width: 2rem;
        }
    }
</style>
@endpush

<section id="home" class="home-hero-section">
    <div class="hero">
        @php $heroMobileUrl = $branding->heroImageMobileUrl(); @endphp
        <img src="{{ $branding->heroImageUrl() }}" class="hero-img {{ $heroMobileUrl ? 'd-none d-md-block' : '' }}" alt="{{ $branding->siteName() }}">
        @if ($heroMobileUrl)
            <img src="{{ $heroMobileUrl }}" class="hero-img d-md-none" alt="{{ $branding->siteName() }}">
        @endif
        <div class="hero-content">
            <span class="hero-kicker text-uppercase fw-bold mb-2 d-block">
                {{ $branding->tagline() ?: __('web.hero_tagline') }}
            </span>
            <h1 class="display-2 fw-bold mb-3">{{ $branding->heroTitle() }}</h1>
            <p class="lead hero-lead mb-4 d-none d-md-block">{{ $branding->heroLead() }}</p>
            @php $departments = $branding->departmentMenus(); @endphp
            <div class="hero-actions">
                @forelse ($departments as $department)
                    <a href="{{ $department['url'] }}" class="btn btn-light hero-cta">{{ $department['shop_label'] }}</a>
                @empty
                    <a href="{{ route('product.List') }}" class="btn btn-light hero-cta">{{ __('web.discover') }}</a>
                @endforelse
            </div>
        </div>
    </div>
</section>

<section id="newCollection" class="py-5">
    <div class="container">
        <div class="home-collection-head d-flex justify-content-between align-items-end mb-4 mb-md-5">
            <div class="section-title">
                <h2 class="fw-bold display-5 mb-0">{{ $branding->collectionTitle() }}</h2>
                <p class="text-muted mt-2">{{ $branding->collectionLead() }}</p>
            </div>
            <a href="{{ route('product.List') }}" class="home-show-all fw-bold text-decoration-none">
                {{ __('web.show_all') }}
            </a>
        </div>
    </div>

    <div class="collection-carousel-wrap">
        <button type="button" class="custom-ctrl collection-ctrl collection-ctrl-prev" aria-label="Previous">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>
        </button>
        <div id="newCollectionTrack" class="collection-track" tabindex="0">
            @foreach($products as $product)
                <div class="collection-slide">
                    <x-web.product-card :product="$product" />
                </div>
            @endforeach
        </div>
        <button type="button" class="custom-ctrl collection-ctrl collection-ctrl-next" aria-label="Next">
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
        </button>
    </div>
    <p class="carousel-swipe-hint d-md-none"><i class="bi bi-arrow-left-right me-1"></i> Swipe to browse</p>
</section>

@php $homeCards = $branding->homeCategoryTiles(); @endphp
@if (count($homeCards) > 0)
<section id="category" class="py-5 home-categories">
    <div class="container">
        <div class="home-card-grid" data-count="{{ count($homeCards) }}" style="--home-card-count: {{ count($homeCards) }}">
            @foreach ($homeCards as $tile)
                <a href="{{ $tile['url'] }}" class="category-box text-decoration-none d-block">
                    <span class="category-img-fill" aria-hidden="true" style="background-image: url('{{ $tile['image'] }}')"></span>
                    <img src="{{ $tile['image'] }}" class="category-img" alt="{{ $tile['name'] }}">
                    <div class="category-overlay">
                        <h3>{{ $tile['name'] }}</h3>
                        <span class="home-card-cta">
                            {{ __('web.see_details') }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

</x-web.layout>
