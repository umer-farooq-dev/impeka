@extends($layout ?? 'layouts.admin.app')

@section('title', translate('Product Authenticity'))

@section('content')
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Product Authenticity') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Issue unique serial numbers with QR codes so customers can verify that a product is genuine') }}</p>
        </div>

        <div class="row g-3 mb-3">
            @foreach([
                'total' => ['label' => translate('Total Serials'), 'class' => 'text-dark'],
                'active' => ['label' => translate('Active'), 'class' => 'text-success'],
                'inactive' => ['label' => translate('Inactive'), 'class' => 'text-warning'],
                'revoked' => ['label' => translate('Revoked'), 'class' => 'text-danger'],
                'flagged' => ['label' => translate('Flagged'), 'class' => 'text-danger'],
            ] as $statKey => $stat)
                <div class="col-6 col-md">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="mb-1 {{ $stat['class'] }}">{{ $stats[$statKey] ?? 0 }}</h3>
                            <p class="fs-12 mb-0">{{ $stat['label'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h3 class="mb-1">{{ translate('Generate Serial Numbers') }}</h3>
                        <p class="fs-12 mb-3">{{ translate('Each serial gets a unique number, a QR link and a hidden security code for the scratch label') }}</p>
                        <form action="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.generate') }}" method="post">
                            @csrf
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="serial-product-id">{{ translate('Product') }} <span class="text-danger">*</span></label>
                                    <select name="product_id" id="serial-product-id" class="custom-select" required>
                                        <option value="" disabled selected>{{ translate('Select product') }}</option>
                                        @foreach($productOptions as $productId => $productName)
                                            <option value="{{ $productId }}" {{ old('product_id', $filters['product_id']) == $productId ? 'selected' : '' }}>{{ $productName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="serial-quantity">{{ translate('Quantity') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" id="serial-quantity" class="form-control" min="1" max="{{ $maxQuantity }}"
                                           value="{{ old('quantity', 1) }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="serial-batch">{{ translate('Batch') }}</label>
                                    <input type="text" name="batch" id="serial-batch" class="form-control" maxlength="100"
                                           value="{{ old('batch') }}" placeholder="{{ translate('Ex: SS26-DRESS-01') }}">
                                </div>
                                <div class="col-12">
                                    <div class="form-check d-flex gap-2">
                                        <input class="form-check-input" type="checkbox" name="activate" value="1" id="serial-activate" checked>
                                        <label class="form-check-label" for="serial-activate">{{ translate('Activate now') }}</label>
                                    </div>
                                    <p class="fs-12 mb-0">{{ translate('Inactive serials show as not yet activated until you activate them') }}</p>
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fi fi-sr-plus"></i> {{ translate('Generate') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @if($showSettings ?? true)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h3 class="mb-1">{{ translate('Authenticity Settings') }}</h3>
                        <p class="fs-12 mb-3">
                            {{ translate('Customers verify products on') }}
                            <a href="{{ route('authenticity.index') }}" target="_blank" class="text-decoration-underline fw-semibold">{{ route('authenticity.index') }}</a>
                        </p>
                        <form action="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.settings') }}" method="post">
                            @csrf
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center gap-3 border rounded p-3">
                                        <div>
                                            <div class="fw-semibold text-dark">{{ translate('Verification Page') }}</div>
                                            <p class="fs-12 mb-0">{{ translate('Turn the public verification page and app check on or off') }}</p>
                                        </div>
                                        <label class="switcher" for="authenticity-status">
                                            <input class="switcher_input" type="checkbox" value="1" name="status" id="authenticity-status" {{ $settings['status'] ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="serial-prefix">{{ translate('Serial Prefix') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="serial_prefix" id="serial-prefix" class="form-control" maxlength="10"
                                           value="{{ $settings['serial_prefix'] }}" required>
                                    <p class="fs-12 mb-0 mt-1">{{ translate('Ex') }}: {{ $settings['serial_prefix'] }}-{{ now()->format('Y') }}-7KQ2M9XA</p>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="suspicious-scan-limit">{{ translate('Suspicious Scan Limit') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="suspicious_scan_limit" id="suspicious-scan-limit" class="form-control" min="1" max="1000"
                                           value="{{ $settings['suspicious_scan_limit'] }}" required>
                                    <p class="fs-12 mb-0 mt-1">{{ translate('A serial verified more times than this is flagged for review') }}</p>
                                </div>
                                <div class="col-12">
                                    <div class="form-check d-flex gap-2">
                                        <input class="form-check-input" type="checkbox" name="require_security_code" value="1" id="require-security-code" {{ $settings['require_security_code'] ? 'checked' : '' }}>
                                        <label class="form-check-label" for="require-security-code">{{ translate('Require security code') }}</label>
                                    </div>
                                    <p class="fs-12 mb-0">{{ translate('Customers must enter the hidden code from the scratch label to verify') }}</p>
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fi fi-sr-disk"></i> {{ translate('Save Information') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-column gap-20">
                    <div class="d-flex justify-content-between align-items-center gap-20 flex-wrap">
                        <h3 class="mb-0 d-flex align-items-center gap-2">
                            {{ translate('Serial List') }}
                            <span class="badge text-dark bg-body-secondary fw-semibold rounded-45">{{ $serials->total() }}</span>
                        </h3>
                        <form action="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.index') }}" method="get" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1 justify-content-end">
                            <div class="min-w-150 min-w-100-mobile"><select name="status" class="custom-select">
                                <option value="">{{ translate('All Status') }}</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}" {{ $filters['status'] === $status ? 'selected' : '' }}>{{ translate(ucfirst($status)) }}</option>
                                @endforeach
                            </select></div>
                            <div class="min-w-150 min-w-100-mobile"><select name="batch" class="custom-select">
                                <option value="">{{ translate('All Batches') }}</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch }}" {{ $filters['batch'] === $batch ? 'selected' : '' }}>{{ $batch }}</option>
                                @endforeach
                            </select></div>
                            <div class="form-check d-flex gap-2 mb-0">
                                <input class="form-check-input" type="checkbox" name="flagged" value="1" id="filter-flagged" {{ $filters['flagged'] ? 'checked' : '' }}>
                                <label class="form-check-label" for="filter-flagged">{{ translate('Flagged only') }}</label>
                            </div>
                            <div class="input-group max-w-300">
                                <input type="search" name="searchValue" class="form-control" placeholder="{{ translate('Search by serial or batch') }}" value="{{ $searchValue }}">
                                <div class="input-group-append search-submit">
                                    <button type="submit"><i class="fi fi-rr-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <form action="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.print') }}" method="post" target="_blank" id="serial-print-form">
                        @csrf
                    </form>

                    @if(count($serials) > 0)
                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" form="serial-print-form" class="btn btn-outline-primary">
                                <i class="fi fi-rr-print"></i> {{ translate('Print Selected Cards') }}
                            </button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover table-borderless align-middle">
                            <thead class="text-capitalize">
                            <tr>
                                <th>{{ translate('Select') }}</th>
                                <th>{{ translate('Serial Number') }}</th>
                                <th>{{ translate('Product') }}</th>
                                <th>{{ translate('Batch') }}</th>
                                <th class="text-center">{{ translate('Status') }}</th>
                                <th class="text-center">{{ translate('Verifications') }}</th>
                                <th>{{ translate('Last Verified') }}</th>
                                <th class="text-center">{{ translate('Action') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($serials as $serial)
                                <tr>
                                    <td>
                                        <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $serial->id }}" form="serial-print-form" aria-label="{{ translate('Select') }}">
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $serial->serial_number }}</span>
                                        @if($serial->is_flagged)
                                            <span class="badge badge-danger text-bg-danger ms-1">{{ translate('Flagged') }}</span>
                                        @endif
                                    </td>
                                    <td><div class="max-w-200 line-2 text-wrap">{{ $serial->product?->name ?? translate('Product not found') }}</div></td>
                                    <td>{{ $serial->batch ?? '-' }}</td>
                                    <td class="text-center">
                                        @php($statusClass = ['active' => 'success', 'inactive' => 'warning', 'revoked' => 'danger'][$serial->status] ?? 'secondary')
                                        <span class="badge text-bg-{{ $statusClass }} badge-{{ $statusClass }}">{{ translate(ucfirst($serial->status)) }}</span>
                                    </td>
                                    <td class="text-center">{{ $serial->verification_count }}</td>
                                    <td>{{ $serial->last_verified_at ? $serial->last_verified_at->format('d M Y, h:i A') : '-' }}</td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-2">
                                            <form action="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.status') }}" method="post">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $serial->id }}">
                                                @if($serial->status === 'active')
                                                    <input type="hidden" name="status" value="revoked">
                                                    <button type="submit" class="btn btn-outline-danger icon-btn" title="{{ translate('Revoke') }}">
                                                        <i class="fi fi-rr-ban"></i>
                                                    </button>
                                                @else
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="btn btn-outline-success icon-btn" title="{{ translate('Activate') }}">
                                                        <i class="fi fi-rr-check"></i>
                                                    </button>
                                                @endif
                                            </form>
                                            <form action="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.flag') }}" method="post">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $serial->id }}">
                                                <input type="hidden" name="flagged" value="{{ $serial->is_flagged ? 0 : 1 }}">
                                                <button type="submit" class="btn btn-outline-warning icon-btn" title="{{ $serial->is_flagged ? translate('Clear Flag') : translate('Flag for Review') }}">
                                                    <i class="fi {{ $serial->is_flagged ? 'fi-sr-flag' : 'fi-rr-flag' }}"></i>
                                                </button>
                                            </form>
                                            <a href="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.scans', ['id' => $serial->id]) }}" class="btn btn-outline-info icon-btn" title="{{ translate('Scan History') }}">
                                                <i class="fi fi-sr-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            {{ $serials->links() }}
                        </div>
                    </div>
                    @if(count($serials) == 0)
                        @include('layouts.admin.partials._empty-state-svg', ['text' => 'no_data_found'], ['image' => 'default'])
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
