@if ($categories->count() > 0 )
    <section class="container rtl">
        <div class="text-center mb-3">
            <span class="d-block text-uppercase fs-14 letter-spacing-0 text-primary">{{ translate('Shop by category') }}</span>
            <h2 class="categories-title m-0 letter-spacing-0">{{ translate('Explore our collections') }}</h2>
        </div>
        <div class="row g-3">
            @foreach($categories as $key => $category)
                @if ($key < 8)
                    <div class="col-6 col-md-{{ $categories->count() >= 4 ? 3 : 12 / max(1, $categories->count()) }} __cate-item">
                        <a href="{{ route('category-products', ['slug' => $category['slug']]) }}" class="d-block position-relative overflow-hidden rounded">
                            <div class="__img mw-100 h-auto">
                                <img loading="lazy" decoding="async" alt="{{ $category->name }}"
                                     src="{{ getStorageImages(path: $category->icon_full_url, type: 'category') }}">
                            </div>
                            <span class="position-absolute w-100 p-3 d-flex flex-column text-align-direction">
                                <span class="h6 mb-1 text-dark">{{ $category->name }}</span>
                                <span class="fs-14 text-dark">{{ translate('Shop now') }} <i class="fi fi-rr-arrow-small-right"></i></span>
                            </span>
                        </a>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
