@if(count($bannerTypeMainBanner) > 0)
<section class="bg-transparent">
    <div class="position-relative rtl">
        <div class="owl-theme owl-carousel hero-slider" data-loop="{{ count($bannerTypeMainBanner) > 1 ? 1 : 0 }}">
            @foreach($bannerTypeMainBanner as $key=>$banner)
                @php($popOutImage = !empty($banner['foreground_image']) ? getStorageImages(path: $banner->foreground_image_full_url, type: 'banner') : null)
                <div class="position-relative {{ $popOutImage ? 'pt-5' : '' }}">
                    <a href="{{ $banner['url'] }}" class="d-block" @if(filled($banner['url'])) target="_blank" @endif>
                        <img class="w-100 __slide-img __slide-img-170" alt="{{ $banner['title'] ?: translate('Banner') }}"
                             src="{{ getStorageImages(path: $banner->photo_full_url, type: 'banner') }}"{!! $loop->first ? ' fetchpriority="high"' : '' !!}>
                    </a>
                    @if(filled($banner['title']) || filled($banner['sub_title']))
                        <div class="position-absolute top-0 h-100 w-100 d-flex align-items-center">
                            <div class="container">
                                <div class="max-w-500 text-align-direction">
                                    <span class="d-block text-uppercase fs-14 letter-spacing-0">{{ $web_config['company_name'] }}</span>
                                    @if(filled($banner['title']))
                                        <h2 class="text-dark">{{ $banner['title'] }}</h2>
                                    @endif
                                    @if(filled($banner['sub_title']))
                                        <p class="text-dark">{{ $banner['sub_title'] }}</p>
                                    @endif
                                    @if(filled($banner['button_text']) && filled($banner['url']))
                                        <a href="{{ $banner['url'] }}" class="btn btn--primary">{{ $banner['button_text'] }} <i class="fi fi-rr-arrow-small-right"></i></a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                    @if($popOutImage)
                        <img class="position-absolute h-100 d-none d-md-block" src="{{ $popOutImage }}" alt="" aria-hidden="true">
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
