<x-admin.header />
<x-admin.aside />

<x-admin.navbar />


@php $isRtl = app()->getLocale() === 'ar'; @endphp

<main id="main">
    <div class="container-fluid">
        <div class="row pt-4">
            <div class="pagetitle d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <h1 class="mb-1">{{ __('products.title') }}</h1>
                    <x-admin.return-button :href="\App\Support\AdminListReturn::href('products', 'products.list', optional($model)->id)" />
                </div>
                @if (optional($model)->id)
                    <a href="{{ url('admin/reviews/' . $model->id) }}" class="btn btn-warning btn-sm">
                        {{ __('products.reviews_button') }}
                    </a>
                @endif
            </div>

            <div class="col-12 pb-4">
                <div class="card">
                    <div class="card-body">

                        {{-- Validation Messages --}}
                        <div class="container">
                            @if($errors->any())
                                <div class="alert alert-danger">
                                    <ul>
                                        @foreach($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        <form id="prevent" action="{{ route('products.edit', $model->id ?? null) }}" method="POST"
                            enctype="multipart/form-data" novalidate>
                            @csrf
                            <input type="hidden" name="return" value="{{ \App\Support\AdminListReturn::fieldValue('products') }}">
                            <div class="row g-4 product-edit-form">
                                <div class="col-lg-6 col-12">
                                    <div class="row">
                                        <div class="col-12 mb-2">
                                            <h6 class="product-form-heading">{{ __('products.product_details') }}</h6>
                                        </div>
                                        <div class="col-md-8 mb-3">
                                            <label for="productName"
                                                class="form-label">{{ __('products.name') }} <x-admin.required /></label>
                                            <input type="text" placeholder="{{ __('products.name_placeholder') }}"
                                                value="{{ old('name', $model->name ?? '') }}"
                                                class="form-control @error('name') is-invalid @enderror"
                                                id="productName" name="name" required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.name')]) }}</div>
                                            @enderror
                                        </div>
                                        @if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'sku'))
                                        <div class="col-md-4 mb-3">
                                            <label for="productSku"
                                                class="form-label">{{ __('products.sku') }} <x-admin.required /></label>
                                            <input type="text" placeholder="{{ __('products.sku_placeholder') }}"
                                                value="{{ old('sku', $model->sku ?? '') }}"
                                                class="form-control @error('sku') is-invalid @enderror"
                                                id="productSku" name="sku" maxlength="32" required>
                                            @error('sku')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.sku')]) }}</div>
                                            @enderror
                                        </div>
                                        @endif

                                        <div class="col-12 mb-3">
                                            <label for="Description"
                                                class="form-label">{{ __('products.description') }}</label>
                                            <textarea class="form-control @error('description') is-invalid @enderror"
                                                placeholder="{{ __('products.description_placeholder') }}"
                                                id="Description" rows="3"
                                                name="description">{{ old('description', $model->description ?? '') }}</textarea>
                                            @error('description')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'slug'))
                                        <div class="col-12 mb-3 border-top pt-3">
                                            <h6>{{ __('seo.title') }}</h6>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label">Slug</label>
                                                    <input type="text" name="slug" class="form-control" value="{{ old('slug', $model->slug ?? '') }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-check mt-4">
                                                        <input type="checkbox" name="is_indexable" value="1" class="form-check-input" @checked(old('is_indexable', $model->is_indexable ?? true))>
                                                        {{ __('seo.indexable') }}
                                                    </label>
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text" name="meta_title_en" class="form-control" placeholder="{{ __('seo.meta_title_en') }}"
                                                           value="{{ old('meta_title_en', $model->meta_title_en ?? '') }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text" name="meta_title_ar" class="form-control" placeholder="{{ __('seo.meta_title_ar') }}"
                                                           value="{{ old('meta_title_ar', $model->meta_title_ar ?? '') }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <textarea name="meta_description_en" class="form-control" rows="2" placeholder="{{ __('seo.meta_description_en') }}">{{ old('meta_description_en', $model->meta_description_en ?? '') }}</textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <textarea name="meta_description_ar" class="form-control" rows="2" placeholder="{{ __('seo.meta_description_ar') }}">{{ old('meta_description_ar', $model->meta_description_ar ?? '') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if (isset($guides) && $guides->isNotEmpty())
                                        <div class="col-12 mb-3">
                                            <label class="form-label">{{ __('guides.product_link') }}</label>
                                            <select name="guide_id" class="form-select">
                                                <option value="">—</option>
                                                @foreach ($guides as $g)
                                                    <option value="{{ $g->id }}" @selected(old('guide_id', $model->guide_id ?? '') == $g->id)>{{ $g->title_en }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @endif

                                        <div class="col-12 mb-3">
                                            <label class="form-label">{{ __('products.category') }} <x-admin.required /></label>
                                            <select name="category_id"
                                                class="form-select @error('category_id') is-invalid @enderror" required>
                                                <option value="" @selected(old('category_id', $model->category_id ?? '') === '')>
                                                    {{ __('products.choose') }}
                                                </option>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}" @selected(old('category_id', $model->category_id ?? '') == $category->id)>
                                                        {{ $category->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('category_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.category')]) }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="form-label">{{ __('products.type') }} <x-admin.required /></label>
                                            <select name="type_id"
                                                class="form-select @error('type_id') is-invalid @enderror" required>
                                                <option value="" @selected(old('type_id', $model->type_id ?? '') === '')>
                                                    {{ __('products.choose') }}
                                                </option>
                                                @foreach($types as $type)
                                                    <option value="{{ $type->id }}" @selected(old('type_id', $model->type_id ?? '') == $type->id)>{{ $type->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('type_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.type')]) }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="form-label">{{ __('products.season') }} <x-admin.required /></label>
                                            <select name="season_id"
                                                class="form-select @error('season_id') is-invalid @enderror" required>
                                                <option value="" @selected(old('season_id', $model->season_id ?? '') === '')>
                                                    {{ __('products.choose') }}
                                                </option>
                                                @foreach($seasons as $season)
                                                    <option value="{{ $season->id }}" @selected(old('season_id', $model->season_id ?? '') == $season->id)>{{ $season->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('season_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.season')]) }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="form-label" for="productColor">{{ __('products.color') }} <x-admin.required /></label>
                                            <input type="text" name="color" id="productColor"
                                                class="form-control @error('color') is-invalid @enderror"
                                                placeholder="{{ __('products.color_placeholder') }}"
                                                value="{{ old('color', $model->color ?? '') }}" required>
                                            @error('color')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.color')]) }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 mb-3">
                                            <h6 class="product-form-heading">{{ __('products.sizes') }} <x-admin.required /></h6>
                                            <p class="small text-muted mb-2">{{ __('products.sizes_hint') }}</p>
                                            <div class="table-responsive product-sizes-wrap @error('quantities') is-invalid @enderror" id="product-sizes-wrap">
                                                <table class="table table-sm align-middle mb-0 product-sizes-table">
                                                    <thead>
                                                        <tr>
                                                            <th class="product-sizes-enabled">{{ __('products.size_enabled') }}</th>
                                                            <th>{{ __('products.size_col') }}</th>
                                                            <th class="product-sizes-qty">{{ __('products.qty') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($sizes as $size)
                                                            @php
                                                                $item = isset($model) && $model->productItems
                                                                    ? $model->productItems->firstWhere('size', $size)
                                                                    : null;
                                                                $sizeId = 'size-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $size);
                                                                $oldQuantities = old('quantities', []);
                                                                $oldQty = array_key_exists($size, $oldQuantities)
                                                                    ? $oldQuantities[$size]
                                                                    : ($item?->quantity);
                                                                $enabled = $oldQty !== null && $oldQty !== '';
                                                            @endphp
                                                            <tr>
                                                                <td class="product-sizes-enabled">
                                                                    <input class="form-check-input m-0 product-size-toggle" type="checkbox"
                                                                        id="{{ $sizeId }}" name="sizes[{{ $size }}]"
                                                                        value="{{ $size }}"
                                                                        data-size-qty="qty-{{ $sizeId }}"
                                                                        {{ $enabled ? 'checked' : '' }}>
                                                                </td>
                                                                <td>
                                                                    <label class="form-check-label mb-0 fw-semibold" for="{{ $sizeId }}">{{ $size }}</label>
                                                                </td>
                                                                <td class="product-sizes-qty">
                                                                    <input type="number" class="form-control form-control-sm product-size-qty"
                                                                        id="qty-{{ $sizeId }}"
                                                                        name="quantities[{{ $size }}]"
                                                                        value="{{ $enabled ? $oldQty : '' }}"
                                                                        placeholder="0" min="0"
                                                                        @disabled(! $enabled)>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="product-sizes-add">
                                                <input type="text" id="custom_size" name="custom_size"
                                                    class="form-control form-control-sm @error('custom_size') is-invalid @enderror"
                                                    value="{{ old('custom_size') }}"
                                                    placeholder="{{ __('products.custom_size_placeholder') }}"
                                                    maxlength="50" aria-label="{{ __('products.custom_size') }}">
                                                <input type="number" id="custom_size_qty" name="custom_size_qty"
                                                    class="form-control form-control-sm" value="{{ old('custom_size_qty') }}"
                                                    placeholder="0" min="0" aria-label="{{ __('products.qty') }}">
                                                <button type="button" class="btn btn-outline-dark btn-sm" id="addCustomSizeBtn">
                                                    {{ __('products.add_size') }}
                                                </button>
                                            </div>
                                            @error('custom_size')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                            <div class="invalid-feedback {{ $errors->has('quantities') ? 'd-block' : '' }}" id="product-sizes-error">
                                                {{ $errors->first('quantities') ?: __('products.sizes_required') }}
                                            </div>
                                        </div>

                                        <div class="col-12 mb-3">
                                            <h6 class="product-form-heading">{{ __('products.size_guide') }}</h6>
                                            @if (!empty(optional($model)->size_chart_path))
                                                @php $removeSizeChart = (string) old('remove_size_chart') === '1'; @endphp
                                                <div class="product-size-chart {{ $removeSizeChart ? 'is-removed' : '' }}" id="product-size-chart">
                                                    <img src="{{ asset('storage/'.$model->size_chart_path) }}"
                                                         alt="{{ __('products.size_guide') }}"
                                                         class="product-size-chart-preview">
                                                    <button type="button" class="btn btn-outline-danger btn-sm product-size-chart-remove" id="remove-size-chart">
                                                        {{ __('products.size_guide_remove') }}
                                                    </button>
                                                    <p class="product-size-chart-note" id="product-size-chart-note">
                                                        {{ __('products.size_guide_remove_pending') }}
                                                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline" id="undo-size-chart">{{ __('products.size_guide_remove_undo') }}</button>
                                                    </p>
                                                    <input type="hidden" name="remove_size_chart" id="remove-size-chart-flag" value="{{ $removeSizeChart ? '1' : '0' }}">
                                                </div>
                                            @endif
                                            <input type="file"
                                                   name="size_chart"
                                                   id="size_chart"
                                                   class="form-control @error('size_chart') is-invalid @enderror"
                                                   accept="image/jpeg,image/png,image/webp">
                                            @error('size_chart')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <p class="form-text mb-0">{{ __('products.size_guide_hint') }}</p>
                                        </div>

                                        <div class="col-12 mb-2">
                                            <h6 class="product-form-heading">{{ __('products.price_section') }}</h6>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label class="form-label" for="productPrice">{{ __('products.regular_price') }} <x-admin.required /></label>
                                            <input type="text" inputmode="decimal" data-amount placeholder="1,000" id="productPrice" required
                                                class="form-control @error('price') is-invalid @enderror" name="price"
                                                value="{{ \App\Support\AmountFormat::display(old('price', $model->price ?? '')) }}">
                                            @error('price')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <div class="invalid-feedback">{{ __('validation.required', ['attribute' => __('products.regular_price')]) }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ __('products.sale_price') }}</label>
                                            <input type="number" placeholder="0" min="0" max="100"
                                                class="form-control @error('sale') is-invalid @enderror" name="sale"
                                                value="{{ old('sale', $model->sale ?? '') }}">
                                            <div class="form-text">{{ __('products.sale_hint') }}</div>
                                            @error('sale')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 col-12">
                                    <h6 class="product-form-heading">{{ __('products.images_section') }}</h6>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">{{ __('products.upload_image') }}</label>
                                        <label class="uploadDiv product-upload-dropzone" for="product-images-input">
                                            <input type="file" id="product-images-input" class="product-upload-input" multiple name="images[]" accept="image/jpeg,image/png,image/webp,image/gif">
                                            <span class="product-upload-copy">
                                                <i class="bx bx-cloud-upload"></i>
                                                <span class="product-upload-title">{{ __('products.drop_or_browse') }}</span>
                                                <span class="product-upload-hint">{{ __('products.allowed_images') }} — JPG, PNG, WEBP</span>
                                                <span class="product-upload-btn">{{ __('products.choose_files') }}</span>
                                            </span>
                                        </label>
                                        <div class="product-upload-previews" id="product-upload-previews" hidden></div>
                                    </div>

                                    <div class="mb-3">
                                        <h6 class="fw-semibold">{{ __('products.product_images') }}</h6>
                                        <div class="d-flex flex-wrap gap-3 product-image-thumbs">
                                            @if($model && $model->productImages)
                                                @foreach($model->productImages as $image)
                                                    <div class="product-image-thumb">
                                                        <img src="{{ asset('storage/' . $image->images) }}"
                                                            class="imgDisplay" alt="" loading="lazy" decoding="async">
                                                        <button type="submit" class="product-image-delete"
                                                            form="delete-image-{{ $image->id }}"
                                                            aria-label="{{ __('products.delete') }}"
                                                            title="{{ __('products.delete') }}">
                                                            <i class="bi bi-trash3-fill"></i>
                                                        </button>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-2"
                                id="submitId">{{ __('products.submit') }}</button>

                        </form>

                        @if($model && $model->productImages)
                            @foreach($model->productImages as $image)
                                <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('image.delete', $image->id) }}" class="d-none" data-admin-confirm-danger="1">
                                    @csrf
                                </form>
                            @endforeach
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- toast -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="error-toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <strong class="me-auto text-danger">Error</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            <!-- The error message will go here -->
        </div>
    </div>
</div>

<!-- Modal -->
<!-- Modal -->
<div class="modal fade" id="previeweModal" tabindex="-1" aria-labelledby="previeweModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="previeweModalLabel">Preview</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pills-home-tab" data-bs-toggle="pill"
                            data-bs-target="#pills-home" type="button" role="tab" aria-controls="pills-home"
                            aria-selected="true">Card</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="pills-profile-tab" data-bs-toggle="pill"
                            data-bs-target="#pills-profile" type="button" role="tab" aria-controls="pills-profile"
                            aria-selected="false">Product Details</button>
                    </li>
                </ul>
                <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-home" role="tabpanel"
                        aria-labelledby="pills-home-tab" tabindex="0">
                        <div class="row justify-content-center">
                            <div class="col-6">
                                <div class="card card-view">
                                    <img class="img-fluid ImagePreview0">
                                    <div class="card-body pt-2">
                                        <h5 class="fc-black card-title text-truncate mb-0" id="productNameCard">
                                            Product Name</h5>
                                        <p class="card-text text-truncate my-lg-1 my-0 fc-gray" id="DescriptionCard">
                                            Description</p>
                                        <span class="fw-bold fs-5"><span id="SalePriceCard2">60</span> LE</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab"
                        tabindex="0">
                        <div class="row ">
                            <div class="col-12">
                                <div class="row">
                                    <div class="col-12 px-2 image-display-dev" style="margin-bottom: 12px;">
                                        <img id="mainImage" class="ImagePreview0  img-fluid img-oneProduct pointer"
                                            alt="" onclick="openImage(this)">

                                    </div>
                                    <div class="col-3 px-2">
                                        <img class="ImagePreview0 img-fluid img-oneProduct-sub pointer img-selected"
                                            alt="" onclick="changeMainImage(this)">
                                    </div>
                                    <div class="col-3 px-2">
                                        <img class="ImagePreview1 img-fluid img-oneProduct-sub pointer" alt=""
                                            onclick="changeMainImage(this)">
                                    </div>
                                    <div class="col-3 px-2">
                                        <img class="ImagePreview2 img-fluid img-oneProduct-sub pointer" alt=""
                                            onclick="changeMainImage(this)">
                                    </div>
                                    <div class="col-3 px-2">
                                        <img class="ImagePreview3 img-fluid img-oneProduct-sub pointer" alt=""
                                            onclick="changeMainImage(this)">
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 pt-4 pt-lg-0">

                                <div class="d-flex justify-content-between align-items-center">
                                    <h1 class="fw-semibold mt-3 fs-3" id="productNameCard2">Product Name</h1>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-2 text-decoration-line-through fw-normal fst-italic fc-gray"><span
                                            id="RegularPriceCard">80</span> LE</span>
                                    <span class="fw-bold fs-2"><span id="SalePriceCard">60</span> LE</span>
                                </div>
                                <p class="fs-5 fw-bolder mb-0 pt-2">Description:</p>
                                <p class="lh-sm" id="DescriptionCard2">Description</p>

                                <div class="d-flex gap-2 flex-column">
                                    <span class="fs-5 fw-bolder">Color:</span>
                                    <div class="d-flex align-items-center gap-2 warp">
                                        <input type="radio" class="btn-check" name="color" id="black" autocomplete="off"
                                            checked>
                                        <label class="color-checked px-3 py-1 fw-semibold pointer"
                                            for="black">Black</label>

                                        <input type="radio" class="btn-check" name="color" id="pink" autocomplete="off">
                                        <label class="color-checked px-3 py-1 fw-semibold pointer"
                                            for="pink">Pink</label>

                                        <input type="radio" class="btn-check" name="color" id="babyBlue"
                                            autocomplete="off">
                                        <label class="color-checked px-3 py-1 fw-semibold pointer" for="babyBlue">Baby
                                            Blue</label>

                                        <input type="radio" class="btn-check" name="color" id="red" autocomplete="off">
                                        <label class="color-checked px-3 py-1 fw-semibold pointer" for="red">Red</label>

                                        <input type="radio" class="btn-check" name="color" id="white"
                                            autocomplete="off">
                                        <label class="color-checked px-3 py-1 fw-semibold pointer"
                                            for="white">White</label>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 flex-column pt-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fs-5 fw-bolder">Size:</span>
                                        <span class="fs-6 fw-normal pointer" data-bs-toggle="modal"
                                            data-bs-target="#sizeModal"
                                            style="text-decoration: underline; text-underline-offset: 2px;">What's
                                            my size?</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 warp">
                                        <input type="radio" class="btn-check" name="size" id="S/M" autocomplete="off">
                                        <label class="color-checked px-3 py-1 fw-semibold pointer" for="S/M">S/M</label>
                                        <input type="radio" class="btn-check" name="size" id="L/XL" autocomplete="off">
                                        <label class="color-checked px-3 py-1 fw-semibold pointer"
                                            for="L/XL">L/XL</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    function changeMainImage(smallImage) {
        const mainImage = document.getElementById('mainImage');
        mainImage.src = smallImage.src;

        // Optional: Add active class to the clicked thumbnail
        const thumbnails = document.querySelectorAll('.img-oneProduct-sub');
        thumbnails.forEach(thumb => thumb.classList.remove('img-selected'));
        smallImage.classList.add('img-selected');
    }

    function bindSizeRow(box) {
        const qty = document.getElementById(box.getAttribute('data-size-qty'));
        if (!qty || box.dataset.bound === '1') return;
        box.dataset.bound = '1';
        if (!box.checked) {
            qty.value = '';
            qty.disabled = true;
        }
        box.addEventListener('change', function () {
            if (box.checked) {
                qty.disabled = false;
                if (qty.value === '') {
                    qty.value = '0';
                }
                qty.focus();
            } else {
                qty.value = '';
                qty.disabled = true;
            }
        });
        qty.addEventListener('input', function () {
            box.checked = qty.value !== '';
        });
    }

    function syncProductSizes(form) {
        form.querySelectorAll('.product-size-toggle').forEach(function (box) {
            const qty = document.getElementById(box.getAttribute('data-size-qty'));
            if (!qty) return;
            if (!box.checked) {
                qty.value = '';
                qty.disabled = true;
            } else {
                qty.disabled = false;
            }
        });
    }

    function productSizesOk() {
        return Array.prototype.some.call(document.querySelectorAll('.product-size-qty'), function (qty) {
            return !qty.disabled && String(qty.value).trim() !== '';
        });
    }

    function paintProductSizes(sizesOk) {
        const sizesWrap = document.getElementById('product-sizes-wrap');
        const sizesError = document.getElementById('product-sizes-error');
        if (!sizesWrap || !sizesError) return;
        sizesWrap.classList.toggle('is-invalid', !sizesOk);
        sizesError.classList.toggle('d-block', !sizesOk);
    }

    function enableProductSubmit(form) {
        form.querySelectorAll('#submitId, button[type="submit"], input[type="submit"]').forEach(function (btn) {
            btn.disabled = false;
        });
    }

    function productFormReady(form) {
        syncProductSizes(form);
        const sizesOk = productSizesOk();
        const fieldsOk = form.checkValidity();
        if (fieldsOk && sizesOk) {
            return true;
        }
        form.classList.add('was-validated');
        form.querySelectorAll('.is-invalid').forEach(function (field) {
            if (typeof field.checkValidity === 'function' && field.checkValidity()) {
                field.classList.remove('is-invalid');
            }
        });
        paintProductSizes(sizesOk);
        return false;
    }

    function focusFirstProductError(form) {
        const firstInvalid = form.querySelector(':invalid');
        const sizesWrap = document.getElementById('product-sizes-wrap');
        const target = firstInvalid || sizesWrap;
        if (!target) return;
        target.scrollIntoView({ block: 'center' });
        if (typeof target.focus === 'function') {
            target.focus({ preventScroll: true });
        }
    }

    // Capture runs before the save confirmation, which disables Submit after OK.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.id !== 'prevent') {
            return;
        }
        if (productFormReady(form)) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        delete form.dataset.adminConfirmOk;
        enableProductSubmit(form);
        focusFirstProductError(form);
    }, true);

    const productForm = document.getElementById('prevent');
    function refreshProductSubmitState(field) {
        if (!productForm) return;
        if (field && typeof field.checkValidity === 'function' && field.checkValidity()) {
            field.classList.remove('is-invalid');
        }
        enableProductSubmit(productForm);
        if (!productForm.classList.contains('was-validated')) return;
        paintProductSizes(productSizesOk());
    }
    productForm?.addEventListener('input', function (event) {
        refreshProductSubmitState(event.target);
    });
    productForm?.addEventListener('change', function (event) {
        refreshProductSubmitState(event.target);
    });

    document.querySelectorAll('.product-size-toggle').forEach(bindSizeRow);

    function sizeKey(value) {
        return String(value || '').trim().toLowerCase();
    }

    function sizeAlreadyListed(name) {
        const wanted = sizeKey(name);
        if (!wanted) return false;
        return [...document.querySelectorAll('.product-sizes-table tbody label')].some(function (label) {
            return sizeKey(label.textContent) === wanted;
        }) || [...document.querySelectorAll('.product-sizes-table input[name^="quantities["]')].some(function (input) {
            const match = input.name.match(/^quantities\[(.*)\]$/);
            return match && sizeKey(match[1]) === wanted;
        });
    }

    function slugSizeId(name) {
        return 'size-' + String(name).replace(/[^A-Za-z0-9_-]+/g, '-') + '-' + Date.now();
    }

    async function addCustomSizeRow() {
        const nameInput = document.getElementById('custom_size');
        const qtyInput = document.getElementById('custom_size_qty');
        const name = (nameInput?.value || '').trim();
        if (!name) {
            nameInput?.focus();
            return;
        }
        if (sizeAlreadyListed(name)) {
            if (window.AdminConfirm) {
                await AdminConfirm.alert({ message: @json(__('products.size_exists')) });
            }
            return;
        }
        const addMessage = window.AdminConfirm && AdminConfirm.addSizeMessage
            ? AdminConfirm.addSizeMessage(name)
            : @json(__('admin.confirm_add_size'));
        const confirmed = window.AdminConfirm
            ? await AdminConfirm.ask({ message: addMessage.replace(':size', name) })
            : true;
        if (!confirmed) {
            return;
        }
        const qty = qtyInput?.value === '' ? '0' : qtyInput.value;
        const sizeId = slugSizeId(name);
        const tbody = document.querySelector('.product-sizes-table tbody');
        const tr = document.createElement('tr');

        const enabledTd = document.createElement('td');
        enabledTd.className = 'product-sizes-enabled';
        const checkbox = document.createElement('input');
        checkbox.className = 'form-check-input m-0 product-size-toggle';
        checkbox.type = 'checkbox';
        checkbox.id = sizeId;
        checkbox.name = 'sizes[' + name + ']';
        checkbox.value = name;
        checkbox.setAttribute('data-size-qty', 'qty-' + sizeId);
        checkbox.checked = true;
        enabledTd.appendChild(checkbox);

        const labelTd = document.createElement('td');
        const label = document.createElement('label');
        label.className = 'form-check-label mb-0 fw-semibold';
        label.htmlFor = sizeId;
        label.textContent = name;
        labelTd.appendChild(label);

        const qtyTd = document.createElement('td');
        qtyTd.className = 'product-sizes-qty';
        const qtyField = document.createElement('input');
        qtyField.type = 'number';
        qtyField.className = 'form-control form-control-sm product-size-qty';
        qtyField.id = 'qty-' + sizeId;
        qtyField.name = 'quantities[' + name + ']';
        qtyField.value = qty;
        qtyField.placeholder = '0';
        qtyField.min = '0';
        qtyTd.appendChild(qtyField);

        tr.appendChild(enabledTd);
        tr.appendChild(labelTd);
        tr.appendChild(qtyTd);
        tbody.appendChild(tr);
        bindSizeRow(checkbox);
        nameInput.value = '';
        qtyInput.value = '';
        tr.scrollIntoView({ block: 'nearest' });
    }

    document.getElementById('addCustomSizeBtn')?.addEventListener('click', addCustomSizeRow);
    document.getElementById('custom_size')?.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            addCustomSizeRow();
        }
    });
    document.getElementById('custom_size_qty')?.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            addCustomSizeRow();
        }
    });

    (function () {
        const chart = document.getElementById('product-size-chart');
        const flag = document.getElementById('remove-size-chart-flag');
        const removeBtn = document.getElementById('remove-size-chart');
        const undoBtn = document.getElementById('undo-size-chart');
        const file = document.getElementById('size_chart');
        if (!chart || !flag) return;

        function setRemoved(removed) {
            flag.value = removed ? '1' : '0';
            chart.classList.toggle('is-removed', removed);
        }

        removeBtn?.addEventListener('click', async function () {
            const confirmed = window.AdminConfirm
                ? await AdminConfirm.ask({
                    message: @json(__('products.size_guide_remove_confirm')),
                    danger: true,
                })
                : true;
            if (!confirmed) return;
            setRemoved(true);
        });

        undoBtn?.addEventListener('click', function () {
            setRemoved(false);
        });

        file?.addEventListener('change', function () {
            if (file.files && file.files.length) {
                setRemoved(false);
            }
        });
    })();

    function openImage(img) {
        // Create a div element for the overlay
        var overlay = document.createElement('div');
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100%';
        overlay.style.height = '100%';
        overlay.style.backgroundColor = 'rgba(0, 0, 0, 0.8)';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '999999999999';

        // Create an image element to display the clicked image
        var largeImg = document.createElement('img');
        largeImg.src = img.src;
        largeImg.style.maxWidth = '90%';
        largeImg.style.maxHeight = '90%';

        // Add the image to the overlay
        overlay.appendChild(largeImg);

        // Add the overlay to the body
        document.body.appendChild(overlay);

        // Close the overlay when clicking outside the image
        overlay.onclick = function (event) {
            if (event.target === overlay) {
                document.body.removeChild(overlay);
            }
        };
    }

    (function () {
        const input = document.getElementById('product-images-input');
        const previews = document.getElementById('product-upload-previews');
        const dropzone = document.querySelector('.product-upload-dropzone');
        if (!input || !previews) {
            return;
        }

        function renderPreviews() {
            previews.replaceChildren();
            const files = Array.from(input.files || []);
            previews.hidden = files.length === 0;
            files.forEach(function (file) {
                const figure = document.createElement('figure');
                figure.className = 'product-upload-preview';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                const caption = document.createElement('figcaption');
                caption.textContent = file.name;
                figure.appendChild(img);
                figure.appendChild(caption);
                previews.appendChild(figure);
            });
        }

        input.addEventListener('change', renderPreviews);
        if (dropzone) {
            dropzone.addEventListener('dragover', function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
            dropzone.addEventListener('dragleave', function () {
                dropzone.classList.remove('is-dragover');
            });
            dropzone.addEventListener('drop', function () {
                dropzone.classList.remove('is-dragover');
            });
        }
    })();
</script>





<x-admin.footer />