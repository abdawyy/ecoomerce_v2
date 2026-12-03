<x-admin.header />
<x-admin.aside />
<x-admin.navbar />

@php
    $isRtl = app()->getLocale() === 'ar';
    $saved = $tiles->keyBy('id');
    $rows = old('tiles');
    if (! is_array($rows)) {
        $rows = $tiles->map(fn ($tile) => [
            'id' => $tile->id,
            'type_id' => $tile->type_id,
            'sort_order' => $tile->sort_order,
            'is_active' => $tile->is_active ? '1' : '0',
            'image_url' => $tile->image_path ? $branding->assetUrl($tile->image_path) : '',
        ])->all();
    } else {
        $rows = array_values($rows);
        foreach ($rows as $index => $row) {
            $existing = isset($row['id']) ? $saved->get($row['id']) : null;
            $rows[$index]['image_url'] = $existing && $existing->image_path
                ? $branding->assetUrl($existing->image_path)
                : '';
            $rows[$index]['is_active'] = (string) ($row['is_active'] ?? '0');
        }
    }
@endphp

<main id="main">
    <div class="container">
        <div class="row pt-4">
            <div class="pagetitle mb-3">
                <h1 class="mb-1">{{ __('shop_brands.admin_title') }}</h1>
                <p class="text-muted mb-0">{{ __('shop_brands.intro') }}</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (! $ready)
                <div class="alert alert-warning">{{ __('shop_brands.missing_table') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.homeBrands.update') }}" method="POST" enctype="multipart/form-data" id="home-brands-form" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
                @csrf
                <input type="hidden" name="tiles_present" value="1">

                <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                    <span class="text-muted" id="home-brand-count" data-template="{{ __('shop_brands.count') }}"></span>
                    <button type="button" class="btn btn-outline-dark" id="home-brand-add" @disabled(! $ready)>
                        {{ __('shop_brands.add') }}
                    </button>
                </div>

                <div id="home-brand-list" class="d-flex flex-column gap-3">
                    @foreach ($rows as $index => $row)
                        @include('admin.home-brands._tile', ['index' => $index, 'row' => $row, 'brands' => $brands])
                    @endforeach
                </div>

                <p class="text-muted mt-3 mb-0 {{ $rows === [] ? '' : 'd-none' }}" id="home-brand-empty">{{ __('shop_brands.empty') }}</p>

                <div class="mt-4">
                    <button type="submit" class="btn btn-dark" @disabled(! $ready)>{{ __('shop_brands.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</main>

<template id="home-brand-template">
    @include('admin.home-brands._tile', [
        'index' => '__INDEX__',
        'row' => ['id' => '', 'type_id' => '', 'sort_order' => '', 'is_active' => '1', 'image_url' => ''],
        'brands' => $brands,
    ])
</template>

<style>
    .home-brand-preview {
        height: 140px;
        padding: 12px;
    }
    .home-brand-preview img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const list = document.getElementById('home-brand-list');
        const addBtn = document.getElementById('home-brand-add');
        const empty = document.getElementById('home-brand-empty');
        const countLabel = document.getElementById('home-brand-count');
        const template = document.getElementById('home-brand-template');

        function plates() {
            return list.querySelectorAll('.home-brand-editor');
        }

        function refresh() {
            const total = plates().length;
            empty.classList.toggle('d-none', total !== 0);
            countLabel.textContent = countLabel.dataset.template.replace(':count', total);
        }

        list.addEventListener('change', function (event) {
            if (!event.target.classList.contains('js-brand-image') || !event.target.files[0]) return;
            const card = event.target.closest('.home-brand-editor');
            const preview = card.querySelector('.home-brand-preview');
            let img = preview.querySelector('img');
            if (!img) {
                img = document.createElement('img');
                img.alt = '';
                preview.appendChild(img);
            }
            img.src = URL.createObjectURL(event.target.files[0]);
        });

        list.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-brand]');
            if (!button) return;
            button.closest('.home-brand-editor').remove();
            refresh();
        });

        addBtn.addEventListener('click', function () {
            if (plates().length >= 24) return;
            const markup = template.innerHTML.replaceAll('__INDEX__', 'new-' + Date.now());
            const wrap = document.createElement('div');
            wrap.innerHTML = markup.trim();
            list.appendChild(wrap.firstElementChild);
            refresh();
        });

        document.getElementById('home-brands-form').addEventListener('submit', function () {
            plates().forEach(function (card, index) {
                card.querySelectorAll('[name]').forEach(function (input) {
                    input.name = input.name.replace(/tiles\[[^\]]+\]/, 'tiles[' + index + ']');
                });
                const sort = card.querySelector('[name$="[sort_order]"]');
                if (sort && sort.value === '') {
                    sort.value = String(index + 1);
                }
            });
        });

        refresh();
    });
</script>

<x-admin.footer />
