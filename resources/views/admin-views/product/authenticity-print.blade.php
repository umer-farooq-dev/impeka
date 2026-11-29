@extends($layout ?? 'layouts.admin.app')

@section('title', translate('Authenticity Cards').' '.date('Y/m/d'))

@push('css_or_js')
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/backend/admin/css/barcode.css') }}"/>
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/backend/admin/css/barcode-a4.css') }}"/>
@endpush

@section('content')
    <div class="content container-fluid">
        <div class="mb-3 d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <h1 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Authenticity Cards') }} ({{ $serials->count() }})
            </h1>
            <button type="button" data-value="print-area" class="btn btn-outline-primary action-print-invoice">
                <i class="fi fi-rr-print"></i> {{ translate('Print') }}
            </button>
        </div>

        @if($serials->isEmpty())
            @include('layouts.admin.partials._empty-state-svg', ['text' => 'no_data_found'], ['image' => 'default'])
        @endif

        <div class="mt-3">
            <h1 class="style-one-br show-div2">
                {{ translate('Built for A4 printing, so it is hidden on smaller devices.') }}
            </h1>
        </div>

        <div id="print-area" class="show-div pb-5">
            @foreach($serials->chunk(21) as $page)
                <div class="barcode-a4">
                    @foreach($page as $serial)
                        <div class="item style24">
                            <span class="barcode_name text-capitalize">{{ Str::limit($serial->product?->name ?? '', 24) }}</span>
                            <div class="barcode_image d-flex justify-content-center overflow-hidden">
                                {!! DNS2D::getBarcodeSVG(route('authenticity.token', ['token' => $serial->token]), 'QRCODE,H', 2, 2) !!}
                            </div>
                            <div class="barcode_code">{{ $serial->serial_number }}</div>
                            @if($requireSecurityCode)
                                <div class="barcode_code">{{ translate('Security Code') }}: {{ $serial->security_code }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endsection
