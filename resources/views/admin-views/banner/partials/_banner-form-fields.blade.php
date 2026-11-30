@php($banner = $banner ?? null)
@php($selectedBannerType = $banner ? $banner['banner_type'] : old('banner_type'))
@php($selectedResource = $banner ? $banner['resource_type'] : old('resource_type'))
@php($selectedResourceId = $banner ? $banner['resource_id'] : null)
@php($selectedProduct = $banner ? ($selectedResource === 'product' ? $selectedResourceId : null) : old('product_id'))
@php($selectedCategory = $banner ? ($selectedResource === 'category' ? $selectedResourceId : null) : old('category_id'))
@php($selectedShop = $banner ? ($selectedResource === 'shop' ? $selectedResourceId : null) : old('shop_id'))
@php($selectedBrand = $banner ? ($selectedResource === 'brand' ? $selectedResourceId : null) : old('brand_id'))
@php($selectedUrl = $banner ? ($selectedResource === 'custom' ? $banner['url'] : '') : old('url'))

<div class="form-group">
    <label class="form-label">{{ translate('Banner type') }} <span class="text-danger">*</span></label>
    <select class="custom-select banner-type-select" name="banner_type"
            data-placeholder="{{ translate('Select banner type') }}">
        <option value="">{{ translate('Select banner type') }}</option>
        @foreach($bannerTypes as $key => $bannerType)
            <option value="{{ $key }}" {{ $selectedBannerType === $key ? 'selected' : '' }}>{{ $bannerType }}</option>
        @endforeach
    </select>
</div>

<div class="form-group">
    <label class="form-label">{{ translate('Resource type') }} <span class="text-danger">*</span></label>
    <select class="custom-select action-display-data" name="resource_type"
            data-placeholder="{{ translate('Select resource type') }}">
        <option value="">{{ translate('Select resource type') }}</option>
        @foreach($resourceTypes as $key => $resourceType)
            <option value="{{ $key }}" {{ $selectedResource === $key ? 'selected' : '' }}>{{ $resourceType }}</option>
        @endforeach
    </select>
</div>

<div class="form-group mb-0 resource-field {{ $selectedResource === 'product' ? '' : 'd--none' }}" data-resource="product">
    <label class="form-label">{{ translate('Product') }} <span class="text-danger">*</span></label>
    <select class="custom-select" name="product_id" data-placeholder="{{ translate('Select product') }}"
            data-ajax-url="{{ route('admin.retail.banner.product-option-search') }}">
        <option value="">{{ translate('Select product') }}</option>
        @if($selectedProduct && isset($resourceLabels['product'][$selectedProduct]))
            <option value="{{ $selectedProduct }}" selected>{{ $resourceLabels['product'][$selectedProduct] }}</option>
        @endif
    </select>
</div>

<div class="form-group mb-0 resource-field {{ $selectedResource === 'category' ? '' : 'd--none' }}" data-resource="category">
    <label class="form-label">{{ translate('Category') }} <span class="text-danger">*</span></label>
    <select class="custom-select" name="category_id" data-placeholder="{{ translate('Select category') }}"
            data-ajax-url="{{ route('admin.retail.banner.category-option-search') }}">
        <option value="">{{ translate('Select category') }}</option>
        @if($selectedCategory && isset($resourceLabels['category'][$selectedCategory]))
            <option value="{{ $selectedCategory }}" selected>{{ $resourceLabels['category'][$selectedCategory] }}</option>
        @endif
    </select>
</div>

<div class="form-group mb-0 resource-field {{ $selectedResource === 'shop' ? '' : 'd--none' }}" data-resource="shop">
    <label class="form-label">{{ translate('Shop') }} <span class="text-danger">*</span></label>
    <select class="custom-select" name="shop_id" data-placeholder="{{ translate('Select shop') }}"
            data-ajax-url="{{ route('admin.retail.banner.shop-option-search') }}">
        <option value="">{{ translate('Select shop') }}</option>
        <option value="{{ $inHouseShop['id'] }}" data-pinned-option {{ $selectedShop == $inHouseShop['id'] ? 'selected' : '' }}>{{ $inHouseShop['name'] }}</option>
        @if($selectedShop && isset($resourceLabels['shop'][$selectedShop]))
            <option value="{{ $selectedShop }}" selected>{{ $resourceLabels['shop'][$selectedShop] }}</option>
        @endif
    </select>
</div>

<div class="form-group mb-0 resource-field {{ $selectedResource === 'brand' ? '' : 'd--none' }}" data-resource="brand">
    <label class="form-label">{{ translate('Brand') }} <span class="text-danger">*</span></label>
    <select class="custom-select" name="brand_id" data-placeholder="{{ translate('Select brand') }}"
            data-ajax-url="{{ route('admin.retail.banner.brand-option-search') }}">
        <option value="">{{ translate('Select brand') }}</option>
        @if($selectedBrand && isset($resourceLabels['brand'][$selectedBrand]))
            <option value="{{ $selectedBrand }}" selected>{{ $resourceLabels['brand'][$selectedBrand] }}</option>
        @endif
    </select>
</div>

<div class="form-group mb-0 resource-field {{ $selectedResource === 'custom' ? '' : 'd--none' }}" data-resource="custom">
    <label class="form-label">{{ translate('Banner URL') }} <span class="text-danger">*</span></label>
    <input type="url" name="url" class="form-control" placeholder="{{ translate('Enter url') }}"
           value="{{ $selectedUrl }}">
</div>

<div class="form-group">
    <label class="form-label" for="banner-title-{{ $banner['id'] ?? 'new' }}">{{ translate('Heading') }}</label>
    <input type="text" class="form-control" name="title" id="banner-title-{{ $banner['id'] ?? 'new' }}" maxlength="120"
           value="{{ $banner['title'] ?? old('title') }}" placeholder="{{ translate('Ex: Elegance in every detail') }}">
</div>

<div class="form-group">
    <label class="form-label" for="banner-sub-title-{{ $banner['id'] ?? 'new' }}">{{ translate('Sub heading') }}</label>
    <input type="text" class="form-control" name="sub_title" id="banner-sub-title-{{ $banner['id'] ?? 'new' }}" maxlength="255"
           value="{{ $banner['sub_title'] ?? old('sub_title') }}">
</div>

<div class="form-group">
    <label class="form-label" for="banner-button-text-{{ $banner['id'] ?? 'new' }}">{{ translate('Button text') }}</label>
    <input type="text" class="form-control" name="button_text" id="banner-button-text-{{ $banner['id'] ?? 'new' }}" maxlength="40"
           value="{{ $banner['button_text'] ?? old('button_text') }}" placeholder="{{ translate('Ex: Shop now') }}">
    <p class="fs-12 mb-0 mt-1">{{ translate('Shown on main banners and promo banners. Leave empty to show only the image.') }}</p>
</div>

<div class="form-group mb-0">
    <label class="form-label" for="banner-foreground-{{ $banner['id'] ?? 'new' }}">{{ translate('Pop-out image') }}</label>
    <input type="file" class="form-control" name="foreground_image" id="banner-foreground-{{ $banner['id'] ?? 'new' }}" accept=".png,.webp">
    <p class="fs-12 mb-0 mt-1">{{ translate('Optional, for main banners. A PNG of the model with a transparent background. It is placed over the banner so the head rises above the banner edge.') }}</p>
    @if(!empty($banner['foreground_image']))
        <div class="d-flex align-items-center gap-2 mt-2">
            <img src="{{ $banner['foreground_image_full_url']['path'] ?? '' }}" alt="" width="48" height="48" class="rounded border object-contain">
            <div class="form-check d-flex gap-2 mb-0">
                <input class="form-check-input" type="checkbox" name="remove_foreground_image" value="1" id="remove-foreground-{{ $banner['id'] }}">
                <label class="form-check-label" for="remove-foreground-{{ $banner['id'] }}">{{ translate('Remove pop-out image') }}</label>
            </div>
        </div>
    @endif
</div>
