@extends('layouts.front-end.app')

@section('title', translate('Verify & Track Your Bag'))

@section('content')
    <div class="container rtl pt-4 pb-5 text-align-direction">
        <div class="card border-0 box-shadow-lg">
            <div class="card-body py-5">
                <div class="mw-1000 mx-auto">
                    <h3 class="text-center text-capitalize fw-semibold fs-25">{{ translate('Verify & Track Your Bag') }}</h3>
                    <p class="text-center opacity-50 mb-4">{{ translate('Scan the QR code on the authenticity card or enter the serial number to check that your product is genuine') }}</p>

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
                                    <h5 class="mb-1 fw-bold">{{ translate('Genuine product') }}</h5>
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
                                <h5 class="mb-1 fw-bold">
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

                    <form action="{{ route('authenticity.verify') }}" method="post" class="p-3">
                        @csrf
                        @if($token)
                            <input type="hidden" name="token" value="{{ $token }}">
                        @endif
                        <div class="bg-section2 p-xl-4 p-3 rounded">
                            <div class="row g-3 p-xxl-3 p-lg-2 p-0 justify-content-between">
                                @if(!$token)
                                    <div class="{{ $requireSecurityCode ? 'col-lg-5 col-md-4 col-sm-6' : 'col-lg-10 col-md-8' }}">
                                        <input class="form-control form-control-sm prepended-form-control text-uppercase" type="text" name="serial_number"
                                               value="{{ $serialNumber }}" maxlength="64" placeholder="{{ translate('Serial Number') }}" required>
                                    </div>
                                @endif
                                @if($requireSecurityCode)
                                    <div class="{{ $token ? 'col-lg-10 col-md-8' : 'col-lg-5 col-md-4 col-sm-6' }}">
                                        <input class="form-control form-control-sm prepended-form-control text-uppercase" type="text" name="security_code"
                                               maxlength="20" autocomplete="off" placeholder="{{ translate('Security Code') }}" required>
                                    </div>
                                @endif
                                <div class="col-lg-2 col-md-4">
                                    <button class="btn btn--primary btn-sm w-100 font-bold" type="submit">{{ translate('Verify') }}</button>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 mx-auto text-center opacity-50">
                            @if($requireSecurityCode)
                                {{ translate('The security code is under the scratch label on your authenticity card') }}
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
