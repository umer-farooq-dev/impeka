@if(getWebConfig(name: 'limited_edition_status'))
    @php($editProduct = $product ?? null)
    @php($vipTiers = app(\App\Services\New\VipMembershipService::class)->settings()['tiers'])
    @php($launchValue = $editProduct?->getRawOriginal('launch_at') ? \Illuminate\Support\Carbon::parse($editProduct->getRawOriginal('launch_at'))->format('Y-m-d\TH:i') : '')
    <div class="mt-3">
        <div class="card">
            <div class="card-header border-0 pb-0">
                <h2 class="mb-1">{{ translate('Limited Edition') }}</h2>
                <p class="fs-12 mb-0">{{ translate('Release the product at a set time, give VIP members early access and limit how many each customer can buy.') }}</p>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <div class="form-check d-flex gap-2">
                            <input type="hidden" name="is_limited_edition" value="0">
                            <input class="form-check-input" type="checkbox" name="is_limited_edition" id="is-limited-edition" value="1" {{ $editProduct?->getRawOriginal('is_limited_edition') ? 'checked' : '' }}>
                            <label class="form-check-label" for="is-limited-edition">{{ translate('This is a limited edition') }}</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="launch-at">{{ translate('Launch date and time') }}</label>
                        <input type="datetime-local" class="form-control" name="launch_at" id="launch-at" value="{{ $launchValue }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="early-access-tier">{{ translate('Early access from tier') }}</label>
                        <select class="form-control form-select" name="early_access_tier" id="early-access-tier">
                            <option value="">{{ translate('No early access') }}</option>
                            @foreach($vipTiers as $tier)
                                <option value="{{ $tier['key'] }}" {{ $editProduct?->getRawOriginal('early_access_tier') === $tier['key'] ? 'selected' : '' }}>{{ $tier['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="purchase-limit">{{ translate('Limit per customer') }}</label>
                        <input type="number" class="form-control" name="purchase_limit" id="purchase-limit" min="0" value="{{ $editProduct?->getRawOriginal('purchase_limit') }}" placeholder="{{ translate('No limit') }}">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
