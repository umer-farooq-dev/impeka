@extends('layouts.admin.app')

@section('title', translate('Fraud Monitor'))

@section('content')
    @php($customerName = fn ($customer) => $customer ? trim($customer->f_name.' '.$customer->l_name) : translate('Guest'))
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Fraud Monitor') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Patterns worth a closer look. Nothing is blocked automatically; review each case and act from the order, customer or authenticity page.') }}</p>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h3 class="mb-3">{{ translate('Alert Rules') }}</h3>
                <form action="{{ route('admin.retail.fraud-monitor.settings') }}" method="post">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-sm-6 col-lg">
                            <label class="form-label" for="high-value-amount">{{ translate('High value COD order') }} ({{ getCurrencySymbol(currencyCode: getCurrencyCode()) }})</label>
                            <input type="number" step="any" min="0" class="form-control" name="high_value_amount" id="high-value-amount" value="{{ $settings['high_value_amount'] }}" required>
                        </div>
                        <div class="col-sm-6 col-lg">
                            <label class="form-label" for="new-account-days">{{ translate('New account (days)') }}</label>
                            <input type="number" min="1" max="365" class="form-control" name="new_account_days" id="new-account-days" value="{{ $settings['new_account_days'] }}" required>
                        </div>
                        <div class="col-sm-6 col-lg">
                            <label class="form-label" for="orders-per-day">{{ translate('Orders in 24 hours above') }}</label>
                            <input type="number" min="1" max="100" class="form-control" name="orders_per_day" id="orders-per-day" value="{{ $settings['orders_per_day'] }}" required>
                        </div>
                        <div class="col-sm-6 col-lg">
                            <label class="form-label" for="refunds-per-month">{{ translate('Refund requests in 30 days') }}</label>
                            <input type="number" min="1" max="100" class="form-control" name="refunds_per_month" id="refunds-per-month" value="{{ $settings['refunds_per_month'] }}" required>
                        </div>
                        <div class="col-sm-6 col-lg">
                            <label class="form-label" for="failed-two-factor">{{ translate('Wrong 2FA codes in 24 hours') }}</label>
                            <input type="number" min="1" max="100" class="form-control" name="failed_two_factor_per_day" id="failed-two-factor" value="{{ $settings['failed_two_factor_per_day'] }}" required>
                        </div>
                        <div class="col-auto">
                            <button type="{{ getDemoModeFormButton(type: 'button') }}" class="btn btn-primary {{ getDemoModeFormButton(type: 'class') }}">
                                <i class="fi fi-sr-disk"></i> {{ translate('Save') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @php($sections = [
            'high_value_new_accounts' => ['title' => translate('High value COD orders from new or guest accounts'), 'hint' => translate('Open cash on delivery orders at or above the amount, placed by a guest or an account newer than the set days')],
            'rapid_orders' => ['title' => translate('Many orders in 24 hours'), 'hint' => translate('One customer placed more orders than the limit in the last 24 hours')],
            'frequent_refunds' => ['title' => translate('Frequent refund requests'), 'hint' => translate('One customer asked for refunds this many times in the last 30 days')],
            'flagged_serials' => ['title' => translate('Flagged authenticity serials'), 'hint' => translate('Serials scanned more often than the suspicious scan limit')],
            'failed_two_factor' => ['title' => translate('Wrong two-factor codes'), 'hint' => translate('Staff accounts with many wrong codes in the last 24 hours')],
        ])

        @foreach($sections as $key => $section)
            <div class="card mb-3">
                <div class="card-body">
                    <h3 class="mb-1 d-flex align-items-center gap-2">
                        {{ $section['title'] }}
                        <span class="badge {{ count($signals[$key]) ? 'text-bg-danger badge-danger' : 'text-dark bg-body-secondary' }} rounded-45">{{ count($signals[$key]) }}</span>
                    </h3>
                    <p class="fs-12 mb-3">{{ $section['hint'] }}</p>
                    @if(count($signals[$key]) === 0)
                        <p class="fs-12 text-muted mb-0">{{ translate('Nothing to review') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless align-middle mb-0">
                                @if($key === 'high_value_new_accounts')
                                    <thead><tr><th>{{ translate('Order') }}</th><th>{{ translate('Customer') }}</th><th>{{ translate('Account created') }}</th><th>{{ translate('Amount') }}</th><th>{{ translate('Status') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($signals[$key] as $order)
                                        <tr>
                                            <td><a href="{{ route('admin.retail.orders.details', ['id' => $order->id]) }}" class="fw-semibold text-dark">#{{ $order->id }}</a></td>
                                            <td>{{ $order->is_guest ? translate('Guest') : $customerName($order->customer) }}</td>
                                            <td>{{ $order->is_guest ? '-' : $order->customer?->created_at?->format('d M Y') }}</td>
                                            <td>{{ setCurrencySymbol(amount: usdToDefaultCurrency(amount: $order->order_amount), currencyCode: getCurrencyCode()) }}</td>
                                            <td>{{ translate(ucfirst(str_replace('_', ' ', $order->order_status))) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                @elseif($key === 'rapid_orders')
                                    <thead><tr><th>{{ translate('Customer') }}</th><th>{{ translate('Orders') }}</th><th>{{ translate('Total') }}</th><th>{{ translate('Latest order') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($signals[$key] as $row)
                                        <tr>
                                            <td>{{ $row->is_guest ? translate('Guest').' #'.$row->customer_id : $customerName($customers->get($row->customer_id)) }}</td>
                                            <td>{{ $row->orders_count }}</td>
                                            <td>{{ setCurrencySymbol(amount: usdToDefaultCurrency(amount: $row->total_amount), currencyCode: getCurrencyCode()) }}</td>
                                            <td><a href="{{ route('admin.retail.orders.details', ['id' => $row->latest_order_id]) }}" class="fw-semibold text-dark">#{{ $row->latest_order_id }}</a></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                @elseif($key === 'frequent_refunds')
                                    <thead><tr><th>{{ translate('Customer') }}</th><th>{{ translate('Refund requests') }}</th><th>{{ translate('Amount requested') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($signals[$key] as $row)
                                        <tr>
                                            <td>{{ $customerName($customers->get($row->customer_id)) }}</td>
                                            <td>{{ $row->refunds_count }}</td>
                                            <td>{{ setCurrencySymbol(amount: usdToDefaultCurrency(amount: $row->total_amount), currencyCode: getCurrencyCode()) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                @elseif($key === 'flagged_serials')
                                    <thead><tr><th>{{ translate('Serial Number') }}</th><th>{{ translate('Product') }}</th><th>{{ translate('Verifications') }}</th><th>{{ translate('Last Verified') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($signals[$key] as $serial)
                                        <tr>
                                            <td><a href="{{ route('admin.retail.product-authenticity.scans', ['id' => $serial->id]) }}" class="fw-semibold text-dark">{{ $serial->serial_number }}</a></td>
                                            <td>{{ $serial->product?->name }}</td>
                                            <td>{{ $serial->verification_count }}</td>
                                            <td>{{ $serial->last_verified_at?->format('d M Y, h:i A') }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                @else
                                    <thead><tr><th>{{ translate('Staff') }}</th><th>{{ translate('Wrong codes') }}</th><th>{{ translate('Last attempt') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($signals[$key] as $row)
                                        <tr>
                                            <td>{{ $row->admin?->name ?? translate('Unknown') }} <span class="fs-12 text-muted">{{ $row->admin?->email }}</span></td>
                                            <td>{{ $row->failures }}</td>
                                            <td>{{ $row->last_failure }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                @endif
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection
