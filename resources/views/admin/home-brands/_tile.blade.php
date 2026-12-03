<div class="card home-brand-editor">
    <div class="card-body">
        <input type="hidden" name="tiles[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <div class="home-brand-preview border rounded bg-white d-flex align-items-center justify-content-center">
                    @if (! empty($row['image_url']))
                        <img src="{{ $row['image_url'] }}" alt="">
                    @endif
                </div>
                <label class="form-label mt-2 mb-1">{{ __('shop_brands.image') }}</label>
                <input type="file" class="form-control js-brand-image" name="tiles[{{ $index }}][image]" accept="image/jpeg,image/png,image/webp,image/gif">
                <div class="form-text">{{ __('shop_brands.replace_hint') }}</div>
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop_brands.brand') }}</label>
                <select class="form-select" name="tiles[{{ $index }}][type_id]" required>
                    <option value="">{{ __('shop_brands.choose_brand') }}</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((string) ($row['type_id'] ?? '') === (string) $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('shop_brands.sort') }}</label>
                <input type="number" class="form-control" name="tiles[{{ $index }}][sort_order]" min="0" max="999" value="{{ $row['sort_order'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <input type="hidden" name="tiles[{{ $index }}][is_active]" value="0">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="tiles[{{ $index }}][is_active]" value="1" id="brand-active-{{ $index }}" @checked((string) ($row['is_active'] ?? '1') !== '0')>
                    <label class="form-check-label" for="brand-active-{{ $index }}">{{ __('shop_brands.active') }}</label>
                </div>
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-outline-danger w-100" data-remove-brand>{{ __('shop_brands.remove') }}</button>
            </div>
        </div>
    </div>
</div>
