@extends($layout ?? 'layouts.admin.app')

@section('title', translate('Scan History'))

@section('content')
    <div class="content container-fluid">
        <div class="mb-3 d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Scan History') }}
            </h2>
            <a href="{{ route(($routePrefix ?? 'admin.retail.product-authenticity').'.index') }}" class="btn btn-outline-primary">
                <i class="fi fi-rr-arrow-left"></i> {{ translate('Back') }}
            </a>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <p class="fs-12 mb-1">{{ translate('Serial Number') }}</p>
                        <h4 class="mb-0">{{ $serial->serial_number }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <p class="fs-12 mb-1">{{ translate('Product') }}</p>
                        <h4 class="mb-0">{{ $serial->product?->name ?? translate('Product not found') }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <p class="fs-12 mb-1">{{ translate('Status') }}</p>
                        <h4 class="mb-0">{{ translate(ucfirst($serial->status)) }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <p class="fs-12 mb-1">{{ translate('Verifications') }}</p>
                        <h4 class="mb-0">{{ $serial->verification_count }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <p class="fs-12 mb-1">{{ translate('First Verified') }}</p>
                        <h4 class="mb-0">{{ $serial->first_verified_at ? $serial->first_verified_at->format('d M Y') : '-' }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="mb-3">{{ translate('Latest Scans') }}</h3>
                <p class="fs-12">{{ translate('Visitor addresses are stored as one-way hashes. The same hash means the same network.') }}</p>
                <div class="table-responsive">
                    <table class="table table-hover table-borderless">
                        <thead class="text-capitalize">
                        <tr>
                            <th>{{ translate('Date') }}</th>
                            <th>{{ translate('Result') }}</th>
                            <th>{{ translate('Source') }}</th>
                            <th>{{ translate('Network') }}</th>
                            <th>{{ translate('Device') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($scans as $scan)
                            <tr>
                                <td>{{ $scan->created_at?->format('d M Y, h:i A') }}</td>
                                <td>{{ translate(ucfirst(str_replace('_', ' ', $scan->result))) }}</td>
                                <td>{{ strtoupper($scan->source) }}</td>
                                <td><code>{{ $scan->ip_hash ? substr($scan->ip_hash, 0, 10) : '-' }}</code></td>
                                <td><div class="max-w-280 line-2 text-wrap">{{ $scan->user_agent ?? '-' }}</div></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if(count($scans) == 0)
                    @include('layouts.admin.partials._empty-state-svg', ['text' => 'no_data_found'], ['image' => 'default'])
                @endif
            </div>
        </div>
    </div>
@endsection
