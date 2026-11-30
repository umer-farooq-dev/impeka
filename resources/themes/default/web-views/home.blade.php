@extends('layouts.front-end.app')

@section('title', $web_config['meta_title'])

@push('css_or_js')
    <link rel="stylesheet" href="{{ theme_asset(path: 'public/assets/front-end/css/owl.theme.default.min.css') }}">
@endpush

@section('content')

<?php
    $orderSuccessIds = session('order_success_ids');
$isNewCustomerInSession = session('isNewCustomerInSession');
session()->forget('order_success_ids');
session()->forget('isNewCustomerInSession');
?>
@include("web-views.partials._order-success-modal",['orderSuccessIds' => $orderSuccessIds,'isNewCustomerInSession' => $isNewCustomerInSession])

<div class="__inline-61 d-flex flex-column gap-20">
        @php($decimalPointSettings = !empty(getWebConfig(name: 'decimal_point_settings')) ? getWebConfig(name: 'decimal_point_settings') : 0)

        @if(isHomeSectionEnabled('hero_banner'))
        @include('web-views.partials._home-top-slider',['bannerTypeMainBanner'=>$bannerTypeMainBanner])
        @endif
        @if(isHomeSectionEnabled('company_reliability'))
        @php($companyReliability = getWebConfig(name: 'company_reliability'))
        @if($companyReliability != null)
            @include('web-views.partials._company-reliability')
        @endif
        @endif
        @if(isHomeSectionEnabled('categories'))
        @include('web-views.partials._category-section-home')
        @endif
        @if(isHomeSectionEnabled('featured_products'))
        @if ($featuredProductsList->count() > 0 )
            <div class="container">
                <div class="__inline-62 section-card-margin">
                    <div class="d-flex justify-content-between align-items-baseline px-3 pt-3">
                        <h2 class="feature-product-title font-bold m-0 text-capitalize h5 letter-spacing-0">
                            {{ translate('Featured Products') }}
                        </h2>
                        <div class="text-end">
                            <a class="text-capitalize view-all-btn-text" href="{{ route('featured-products') }}">
                                <span class="view-btn-text">{{ translate('View All') }}</span>
                                <i class="czi-view-list"></i>
                            </a>
                        </div>
                    </div>
                    <div class="feature-product">
                        <div class="carousel-wrap p-1">
                            <div class="owl-carousel featured_products_listSlide owl-theme" data-slide-items="{{ count($featuredProductsList) }}">
                                @foreach($featuredProductsList as $product)
                                    <div>
                                        @include('web-views.partials._feature-product',['product'=>$product, 'decimal_point_settings'=>$decimalPointSettings])
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @endif
        @if(isHomeSectionEnabled('flash_deal'))
        @if ($flashDeal['flashDeal'] && $flashDeal['flashDealProducts'] && count($flashDeal['flashDealProducts']) > 0)
            @include('web-views.partials._flash-deal', ['decimal_point_settings'=>$decimalPointSettings])
        @endif
        @endif
        @if(isHomeSectionEnabled('promo_banners'))
        @if ($bannerTypeMainSectionBanners->isNotEmpty())
            <div class="container rtl">
                <div class="row g-3">
                    @foreach ($bannerTypeMainSectionBanners->take(3) as $mainSectionBanner)
                        <div class="col-md-{{ 12 / min(3, $bannerTypeMainSectionBanners->count()) }}">
                            <a href="{{ $mainSectionBanner->url }}" class="d-block position-relative overflow-hidden rounded">
                                <img loading="lazy" class="d-block footer_banner_img __inline-63" alt="{{ $mainSectionBanner->title ?: translate('Banner') }}"
                                     src="{{ getStorageImages(path: $mainSectionBanner->photo_full_url, type: 'wide-banner') }}">
                                @if(filled($mainSectionBanner->title))
                                    <span class="position-absolute top-0 h-100 d-flex flex-column justify-content-center p-4 max-w-500 text-align-direction">
                                        <span class="h5 text-dark mb-1">{{ $mainSectionBanner->title }}</span>
                                        @if(filled($mainSectionBanner->sub_title))
                                            <span class="fs-14 text-dark mb-2">{{ $mainSectionBanner->sub_title }}</span>
                                        @endif
                                        @if(filled($mainSectionBanner->button_text))
                                            <span class="btn btn--primary btn-sm align-self-start">{{ $mainSectionBanner->button_text }} <i class="fi fi-rr-arrow-small-right"></i></span>
                                        @endif
                                    </span>
                                @endif
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        @endif

        @if(isHomeSectionEnabled('auction'))
        @if(function_exists('getCheckAddonPublishedStatus') && getCheckAddonPublishedStatus(moduleName: 'Auction') && getWebConfig(name: 'auction_feature_status'))
            @include(auctionThemeView('web-views.partials._auction-home-slider'), ['auctionProducts' => $auctionProducts])
       @endif
        @endif



        @if(isHomeSectionEnabled('featured_deal'))
         @if($featuredDealProducts->isNotEmpty())
            <section class="featured_deal pb-3">
                <div class="container">
                    <div class="__featured-deal-wrap bg--light px-0-mobile">
                        <div class="d-flex flex-wrap justify-content-between align-items-sm-start gap-8 mb-xxl-4 mb-3">
                            <div class="w-0 flex-grow-1">
                                <span class="featured_deal_title font-bold text-dark">{{ translate('Featured Deal')}}</span>
                                <br>
                                <span class="text-left">{{ translate('See the latest deals and exciting new offers')}}!</span>
                            </div>
                            <div>
                                <a class="text-capitalize view-all-btn-text" href="{{ route('featured-deal-products') }}">
                                    <span class="view-btn-text">{{ translate('View All') }}</span>
                                    <i class="czi-view-list"></i>
                                </a>
                            </div>
                        </div>
                        <div class="owl-carousel owl-theme new-arrivals-product" data-slide-items="{{ count($featuredDealProducts) }}">
                           @foreach(personalizeProducts($featuredDealProducts) as $key=>$product)
                                @include('web-views.partials._product-card-1',['product'=>$product, 'decimal_point_settings'=>$decimalPointSettings])
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
         @endif
        @endif

        @if(isHomeSectionEnabled('clearance_sale'))
        @include('web-views.partials._clearance-sale-products', ['clearanceSaleProducts' => $clearanceSaleProducts])
        @endif


        @php($businessMode = getWebConfig(name: 'business_mode'))
        @if(isHomeSectionEnabled('top_sellers'))
        @if ($businessMode == 'multi' && count($topVendorsList) > 0)
            @include('web-views.partials._top-sellers')
        @endif
        @endif

        @if(isHomeSectionEnabled('deal_of_the_day'))
        @include('web-views.partials._deal-of-the-day', ['decimal_point_settings' => $decimalPointSettings])
        @endif

        <section class="new-arrival-section">

            @if (isHomeSectionEnabled('new_arrivals') && $newArrivalProducts->count() >0 )
                <div class="container rtl">
                    <div class="section-header">
                        <h2 class="arrival-title d-block mb-1">
                            <div class="text-capitalize">
                                {{ translate('New arrivals')}}
                            </div>
                        </h2>
                    </div>
                </div>
                <div class="container rtl mb-3 overflow-hidden">
                    <div class="py-2">
                        <div class="new_arrival_product">
                            <div class="carousel-wrap">
                                <div class="owl-carousel owl-theme new-arrivals-product" data-slide-items="{{ count($newArrivalProducts) }}">
                                    @foreach($newArrivalProducts as $key=> $product)
                                        @include('web-views.partials._product-card-2',['product'=>$product,'decimal_point_settings'=>$decimalPointSettings])
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="container rtl px-0 px-md-3">
                <div class="row g-3 mx-max-md-0">

                    @if (isHomeSectionEnabled('best_selling') && $bestSellProduct->count() >0)
                        @include('web-views.partials._best-selling')
                    @endif

                    @if (isHomeSectionEnabled('top_rated') && $topRatedProducts->count() >0)
                        @include('web-views.partials._top-rated')
                    @endif
                </div>
            </div>
        </section>


        @if (isHomeSectionEnabled('footer_banners') && count($bannerTypeFooterBanner) > 1)
            <div class="container rtl">
                <div class="promotional-banner-slider owl-carousel owl-theme">
                    @foreach($bannerTypeFooterBanner as $banner)
                        <a href="{{ $banner['url'] }}" class="d-block" target="_blank">
                            <img loading="lazy" class="footer_banner_img __inline-63"  alt="" src="{{ getStorageImages(path:$banner->photo_full_url, type: 'banner') }}">
                        </a>
                    @endforeach
                </div>
            </div>
        @elseif (isHomeSectionEnabled('footer_banners') && count($bannerTypeFooterBanner) == 1)
            <div class="container rtl">
                <div class="row">
                    @foreach($bannerTypeFooterBanner as $banner)
                        <div class="col-md-6">
                            <a href="{{ $banner['url'] }}" class="d-block" target="_blank">
                                <img loading="lazy" class="footer_banner_img __inline-63"  alt="" src="{{ getStorageImages(path:$banner->photo_full_url, type: 'banner') }}">
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(isHomeSectionEnabled('brands') && $web_config['brand_setting'] && $brands->count() > 0)
            <section class="container rtl">

                <div class="section-header align-items-center mb-1">
                    <h2 class="text-black font-bold __text-22px mb-0">
                        <span> {{translate('Brands')}}</span>
                    </h2>
                    <div class="__mr-2px">
                        <a class="text-capitalize view-all-btn-text" href="{{route('brands')}}">
                            <span class="view-btn-text">{{ translate('View All') }}</span>
                            <i class="czi-view-list"></i>
                        </a>
                    </div>
                </div>

                <div class="mt-sm-3 mb-0 brand-slider">
                    <div class="owl-carousel owl-theme p-2 brands-slider" data-slide-items="{{ count($brands) }}">
                        @php($brandCount=0)
                        @foreach($brands as $brand)
                            @if($brandCount < 15 && !empty($brand['slug']))
                                <div class="text-center">
                                    <a href="{{ route('brand-products', ['slug' => $brand['slug']]) }}"
                                       class="__brand-item">
                                        <img loading="lazy" alt="{{ $brand?->image_alt_text ?? translate('Brand') }}"
                                             src="{{ getStorageImages(path: $brand->image_full_url, type: 'brand') }}">
                                    </a>
                                </div>
                            @endif
                            @php($brandCount++)
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if (isHomeSectionEnabled('category_products') && $homeCategories->count() > 0)
            <div class="d-flex flex-column gap-20" data-home-category-sections @if ($homeCategorySectionsNextPage !== null) data-home-category-sections-url="{{ $homeCategorySectionsUrl }}" @endif>
                @include('web-views.partials._category-wise-products', ['decimal_point_settings' => $decimalPointSettings])
                @include('web-views.partials._category-wise-products-loader')
            </div>
        @endif

    </div>

    <span id="direction-from-session" data-value="{{ session()->get('direction') }}"></span>
@endsection

@push('script')
    @if($orderSuccessIds)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('order_successfully');
                var orderModal = new bootstrap.Modal(modalEl, {
                    backdrop: 'static',
                    keyboard: false
                });
                orderModal.show();


                document.querySelectorAll('.copy-order-id').forEach(function(copyBtn) {
                    copyBtn.addEventListener('click', function() {
                        let orderTextEl = null;
                        orderTextEl = this.closest('tr')?.querySelector('.order-id-text');
                        if (!orderTextEl) {
                            orderTextEl = this.parentElement.querySelector('.order-id-text');
                        }
                        const orderText = orderTextEl?.textContent.trim();
                        if (orderText) {
                            navigator.clipboard.writeText(orderText).then(() => {
                                toastMagic.success('Order ID copied successfully!');
                            }).catch(err => {
                                console.warn('Clipboard error:', err);
                                toastMagic.warning('Unable to copy. Clipboard requires HTTPS or localhost.');
                            });
                        }
                    });
                });
                document.getElementById('modal-close-btn').addEventListener('click', function() {
                    setTimeout(() => { orderModal.hide(); }, 600);
                });
            });
        </script>
    @endif

    @if(Request::is('/') && \Illuminate\Support\Facades\Cookie::has('popup_banner') == false && empty($orderSuccessIds))
        <script>
            $(document).ready(function () {
                window.showPopupBanner && window.showPopupBanner();
            });
        </script>
        @php(\Illuminate\Support\Facades\Cookie::queue('popup_banner', 'off', 1))
    @endif
    <script src="{{ theme_asset(path: 'public/assets/front-end/js/home.js') }}" defer></script>

@endpush

