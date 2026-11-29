{{-- Shared by both storefront themes: size recommendation form and complete-the-look list. Uses Bootstrap utility classes only. --}}
@php($sizeService = app(\App\Services\New\SizeRecommendationService::class))
@php($lookService = app(\App\Services\New\CompleteTheLookService::class))
@php($sizeChart = $sizeService->isEnabled() && $product instanceof \App\Models\Product ? $sizeService->chartForProduct($product) : null)
@if($sizeChart)
    @php($sizeResult = request()->hasAny(['bust', 'waist', 'hips']) ? $sizeService->recommend($sizeChart, request()->only(['bust', 'waist', 'hips'])) : null)
    <div class="border rounded p-3 mt-3" id="find-my-size">
        <div class="fw-bold mb-2">{{ translate('Find your size') }}</div>
        <form action="{{ url()->current() }}#find-my-size" method="get" class="row g-2 align-items-end">
            @foreach(['bust' => translate('Bust'), 'waist' => translate('Waist'), 'hips' => translate('Hips')] as $key => $label)
                <div class="col-4 col-md-3">
                    <label class="fs-12 mb-1" for="fit-{{ $key }}">{{ $label }} (cm)</label>
                    <input type="number" step="0.1" min="30" max="250" class="form-control form-control-sm" name="{{ $key }}" id="fit-{{ $key }}" value="{{ request($key) }}">
                </div>
            @endforeach
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-sm btn-primary btn--primary w-100">{{ translate('Suggest size') }}</button>
            </div>
        </form>
        @if($sizeResult)
            <div class="mt-2 fs-14">
                {{ translate('Suggested size') }}: <strong>{{ $sizeResult['size'] }}</strong>
                @if(!$sizeResult['exact'])
                    <div class="fs-12 text-muted">{{ translate('Closest match') }}: {{ implode(', ', $sizeResult['notes']) }}</div>
                @endif
                <div class="fs-12 text-muted">{{ translate('This is guidance from our size chart, not a guaranteed fit. Check the fit notes too.') }}</div>
            </div>
        @endif
    </div>
@endif

@if($lookService->isEnabled() && $product instanceof \App\Models\Product)
    @php($lookProducts = $lookService->forProduct($product))
    @if($lookProducts->isNotEmpty())
        <div class="mt-3">
            <div class="fw-bold mb-2">{{ translate('Complete the look') }}</div>
            <div class="row g-2">
                @foreach($lookProducts as $lookProduct)
                    <div class="col-6 col-md-3">
                        <a href="{{ route('product', ['slug' => $lookProduct->slug]) }}" class="d-block border rounded p-2 h-100 text-reset text-decoration-none">
                            <img loading="lazy" class="img-fluid rounded mb-1" src="{{ getStorageImages(path: $lookProduct->thumbnail_full_url, type: 'product') }}" alt="{{ $lookProduct->name }}">
                            <div class="fs-12">{{ \Illuminate\Support\Str::limit($lookProduct->name, 40) }}</div>
                            <div class="fs-12 fw-bold">{{ webCurrencyConverter(amount: $lookProduct->unit_price) }}</div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endif
