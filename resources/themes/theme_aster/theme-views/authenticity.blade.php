@extends('theme-views.layouts.app')

@section('title', translate('Verify & Track Your Bag').' | '.$web_config['company_name'].' '.translate('eCommerce'))

@section('content')
    <main class="main-content d-flex flex-column gap-3 py-3 mb-sm-5">
        <div class="container">
            <div class="card h-100">
                <div class="card-body py-xxl-5 py-lg-4 px-sm-4">
                    <h2 class="mb-2 text-center">{{ translate('Verify & Track Your Bag') }}</h2>
                    <p class="text-muted text-center mb-4">{{ translate('Scan the QR code on the authenticity card or enter the serial number to check that your product is genuine') }}</p>

                    @if($verification)
                        @php($serial = $verification['serial'])
                        @if($verification['result'] === 'authentic')
                            <div class="alert alert-success d-flex gap-3 align-items-center" role="alert">
                                @if($serial->product)
                                    <img loading="lazy" width="80" height="80" class="rounded"
                                         src="{{ getStorageImages(path: $serial->product->thumbnail_full_url, type: 'product') }}"
                                         alt="{{ $serial->product->name }}">
                                @endif
                                <div>
                                    <h5 class="mb-1">{{ translate('Genuine product') }}</h5>
                                    <div>{{ $serial->product?->name }}</div>
                                    <div class="fs-14">{{ translate('Serial Number') }}: <strong>{{ $serial->serial_number }}</strong></div>
                                    @if($serial->batch)
                                        <div class="fs-14">{{ translate('Batch') }}: {{ $serial->batch }}</div>
                                    @endif
                                    <div class="fs-14">{{ translate('Issued on') }}: {{ $serial->created_at->format('d M Y') }}</div>
                                </div>
                            </div>
                            @include('admin-views.product.partials._storefront-bag-owner')
                            @if($verification['previous_verifications'] > 0)
                                <div class="alert alert-warning" role="alert">
                                    {{ translate('This serial has been verified :count times before. First verified on :date.', ['count' => $verification['previous_verifications'], 'date' => $serial->first_verified_at->format('d M Y')]) }}
                                    {{ translate('If you bought this product as new and did not check it before, please contact us.') }}
                                </div>
                            @else
                                <div class="alert alert-info" role="alert">{{ translate('This is the first time this serial has been verified.') }}</div>
                            @endif
                        @else
                            <div class="alert alert-danger" role="alert">
                                <h5 class="mb-1">
                                    {{ [
                                        'not_found' => translate('Serial number not found'),
                                        'invalid_code' => translate('Security code does not match'),
                                        'inactive' => translate('This serial is not activated yet'),
                                        'revoked' => translate('This serial is no longer valid'),
                                    ][$verification['result']] ?? translate('Could not verify this product') }}
                                </h5>
                                <div>{{ translate('Please check the details and try again, or contact our support team for help.') }}</div>
                            </div>
                        @endif
                    @endif

                    <form action="{{ route('authenticity.verify') }}" method="post" class="p-sm-3">
                        @csrf
                        @if($token)
                            <input type="hidden" name="token" value="{{ $token }}">
                        @endif
                        <div class="section-bg-cmn rounded-10 p-xl-5 p-4">
                            <div class="row g-3 align-items-end">
                                @if(!$token)
                                    <div class="{{ $requireSecurityCode ? 'col-sm-6 col-lg-5' : 'col-sm-12 col-lg-10' }}">
                                        <div class="form-group">
                                            <label for="serial_number">{{ translate('Serial Number') }}</label>
                                            <input type="text" id="serial_number" name="serial_number" class="form-control text-uppercase" maxlength="64"
                                                   value="{{ $serialNumber }}" placeholder="{{ translate('Serial Number') }}" required>
                                        </div>
                                    </div>
                                @endif
                                @if($requireSecurityCode)
                                    <div class="{{ $token ? 'col-sm-12 col-lg-10' : 'col-sm-6 col-lg-5' }}">
                                        <div class="form-group">
                                            <label for="security_code">{{ translate('Security Code') }}</label>
                                            <input type="text" id="security_code" name="security_code" class="form-control text-uppercase" maxlength="20"
                                                   autocomplete="off" placeholder="{{ translate('Security Code') }}" required>
                                        </div>
                                    </div>
                                @endif
                                <div class="col-sm-12 col-lg-2">
                                    <button type="submit" class="btn btn-primary w-100 h-45 flex-grow-1">{{ translate('Verify') }}</button>
                                </div>
                            </div>
                        </div>
                    </form>
                    @if($requireSecurityCode)
                        <p class="text-muted text-center mt-4">{{ translate('The security code is under the scratch label on your authenticity card') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </main>
@endsection
