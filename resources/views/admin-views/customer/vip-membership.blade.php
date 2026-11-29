@extends('layouts.admin.app')

@section('title', translate('VIP Membership'))

@section('content')
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('VIP Membership') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Customers move up tiers automatically from the value of their delivered orders. Benefits you write here are shown to them on their profile.') }}</p>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('admin.people.customer.vip-membership.update') }}" method="post">
                    @csrf
                    <div class="d-flex justify-content-between align-items-end gap-3 flex-wrap mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <label class="switcher" for="vip-status">
                                <input class="switcher_input" type="checkbox" value="1" name="status" id="vip-status" {{ $settings['status'] ? 'checked' : '' }}>
                                <span class="switcher_control"></span>
                            </label>
                            <label class="form-label mb-0" for="vip-status">{{ translate('Show membership tiers to customers') }}</label>
                        </div>
                        <div>
                            <label class="form-label" for="vip-period">{{ translate('Count orders from the last (months)') }}</label>
                            <input type="number" class="form-control" name="period_months" id="vip-period" min="1" max="60" value="{{ $settings['period_months'] }}" required>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-borderless align-middle mb-0">
                            <thead>
                            <tr>
                                <th>{{ translate('Tier name') }}</th>
                                <th>{{ translate('From spend') }} ({{ getCurrencySymbol(currencyCode: getCurrencyCode()) }})</th>
                                <th class="min-w-200">{{ translate('Benefits shown to customers') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($tierRows as $index => $tier)
                                <tr>
                                    <td>
                                        <input type="hidden" name="tiers[{{ $index }}][key]" value="{{ $tier['key'] }}">
                                        <input type="text" class="form-control" name="tiers[{{ $index }}][name]" maxlength="50" value="{{ $tier['name'] }}" placeholder="{{ translate('Ex') }}: Gold">
                                    </td>
                                    <td><input type="number" step="any" min="0" class="form-control" name="tiers[{{ $index }}][min_spend]" value="{{ $tier['min_spend'] }}"></td>
                                    <td><input type="text" class="form-control" name="tiers[{{ $index }}][benefits]" maxlength="500" value="{{ $tier['benefits'] }}"></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="fs-12 mt-2">{{ translate('Leave a name empty to remove that tier. Spend is counted in the store currency on delivered orders only.') }}</p>
                    <div class="d-flex justify-content-end">
                        <button type="{{ getDemoModeFormButton(type: 'button') }}" class="btn btn-primary {{ getDemoModeFormButton(type: 'class') }}">
                            <i class="fi fi-sr-disk"></i> {{ translate('Save Information') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="mb-1">{{ translate('Birthday Offer') }}</h3>
                <p class="fs-12 mb-3">{{ translate('On their birthday, customers who added a date of birth get a one-time coupon by email. It works like any other coupon at checkout.') }}</p>
                <form action="{{ route('admin.people.customer.vip-membership.birthday') }}" method="post">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-2">
                                <label class="switcher" for="birthday-status">
                                    <input class="switcher_input" type="checkbox" value="1" name="status" id="birthday-status" {{ $birthday['status'] ? 'checked' : '' }}>
                                    <span class="switcher_control"></span>
                                </label>
                                <label class="form-label mb-0" for="birthday-status">{{ translate('Send birthday coupons') }}</label>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="birthday-discount-type">{{ translate('Discount type') }}</label>
                            <select name="discount_type" id="birthday-discount-type" class="custom-select">
                                <option value="percentage" {{ $birthday['discount_type'] === 'percentage' ? 'selected' : '' }}>{{ translate('Percentage') }}</option>
                                <option value="amount" {{ $birthday['discount_type'] === 'amount' ? 'selected' : '' }}>{{ translate('Amount') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="birthday-discount">{{ translate('Discount') }}</label>
                            <input type="number" step="any" min="0" class="form-control" name="discount" id="birthday-discount" value="{{ $birthday['discount'] }}" required>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="birthday-max">{{ translate('Max discount') }}</label>
                            <input type="number" step="any" min="0" class="form-control" name="max_discount" id="birthday-max" value="{{ $birthday['max_discount'] }}">
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="birthday-min">{{ translate('Minimum purchase') }}</label>
                            <input type="number" step="any" min="0" class="form-control" name="min_purchase" id="birthday-min" value="{{ $birthday['min_purchase'] }}">
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="birthday-days">{{ translate('Valid for (days)') }}</label>
                            <input type="number" min="1" max="90" class="form-control" name="valid_days" id="birthday-days" value="{{ $birthday['valid_days'] }}" required>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <label class="form-label" for="birthday-vendor">{{ translate('Applies to') }}</label>
                            <select name="vendor" id="birthday-vendor" class="custom-select">
                                <option value="inhouse" {{ $birthday['vendor'] === 'inhouse' ? 'selected' : '' }}>{{ translate('In-house products') }}</option>
                                <option value="all" {{ $birthday['vendor'] === 'all' ? 'selected' : '' }}>{{ translate('All vendors') }}</option>
                            </select>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="{{ getDemoModeFormButton(type: 'button') }}" class="btn btn-primary {{ getDemoModeFormButton(type: 'class') }}">
                                <i class="fi fi-sr-disk"></i> {{ translate('Save Information') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
