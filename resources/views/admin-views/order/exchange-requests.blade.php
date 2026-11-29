@extends($layout ?? 'layouts.admin.app')

@section('title', translate('Exchange Requests'))

@section('content')
    @php($routePrefix = $routePrefix ?? 'admin.retail.exchange-requests')
    @php($statusClasses = ['pending' => 'warning', 'approved' => 'info', 'rejected' => 'danger', 'completed' => 'success'])
    @php($actionLabels = ['approved' => translate('Approve'), 'rejected' => translate('Reject'), 'completed' => translate('Mark Exchanged')])
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Exchange Requests') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Customers ask to swap a delivered item for another size or colour. No money is refunded.') }}</p>
        </div>

        <div class="row g-3 mb-3">
            @foreach($statusCounts as $statusKey => $count)
                <div class="col-6 col-md-3">
                    <a href="{{ route($routePrefix.'.index', ['status' => $statusKey]) }}" class="card h-100 {{ $status === $statusKey ? 'border-primary' : '' }}">
                        <div class="card-body">
                            <h3 class="mb-1 text-{{ $statusClasses[$statusKey] ?? 'dark' }}">{{ $count }}</h3>
                            <p class="fs-12 mb-0 text-dark">{{ translate(ucfirst($statusKey)) }}</p>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-column gap-20">
                    <div class="d-flex justify-content-between align-items-center gap-20 flex-wrap">
                        <h3 class="mb-0 d-flex align-items-center gap-2">
                            {{ translate('Request List') }}
                            <span class="badge text-dark bg-body-secondary fw-semibold rounded-45">{{ $exchanges->total() }}</span>
                        </h3>
                        <form action="{{ route($routePrefix.'.index') }}" method="get" class="d-flex align-items-center gap-2 flex-wrap">
                            @if($status)
                                <input type="hidden" name="status" value="{{ $status }}">
                            @endif
                            <div class="input-group max-w-300">
                                <input type="search" name="searchValue" class="form-control" placeholder="{{ translate('Search by order ID') }}" value="{{ $searchValue }}">
                                <div class="input-group-append search-submit">
                                    <button type="submit"><i class="fi fi-rr-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-borderless align-middle">
                            <thead class="text-capitalize">
                            <tr>
                                <th>{{ translate('ID') }}</th>
                                <th>{{ translate('Order') }}</th>
                                <th>{{ translate('Product') }}</th>
                                <th>{{ translate('Customer') }}</th>
                                <th class="min-w-200">{{ translate('Reason') }}</th>
                                <th class="text-center">{{ translate('Status') }}</th>
                                <th class="min-w-200">{{ translate('Action') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($exchanges as $exchange)
                                <tr>
                                    <td>{{ $exchange->id }}</td>
                                    <td>
                                        <a href="{{ route($orderRoute, ['id' => $exchange->order_id]) }}" class="text-dark fw-semibold">#{{ $exchange->order_id }}</a>
                                        <div class="fs-12">{{ $exchange->created_at?->format('d M Y') }}</div>
                                    </td>
                                    <td><div class="max-w-200 line-2 text-wrap">{{ $exchange->product?->name ?? translate('Product not found') }}</div></td>
                                    <td>{{ trim(($exchange->customer?->f_name ?? '').' '.($exchange->customer?->l_name ?? '')) ?: translate('Customer not found') }}</td>
                                    <td>
                                        <div class="max-w-280 text-wrap">{{ $exchange->reason }}</div>
                                        @if($exchange->preferred_option)
                                            <div class="fs-12 mt-1">{{ translate('Preferred') }}: {{ $exchange->preferred_option }}</div>
                                        @endif
                                        @if($exchange->note)
                                            <div class="fs-12 mt-1 text-muted">{{ translate('Note') }}: {{ $exchange->note }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge text-bg-{{ $statusClasses[$exchange->status] ?? 'secondary' }} badge-{{ $statusClasses[$exchange->status] ?? 'secondary' }}">{{ translate(ucfirst($exchange->status)) }}</span>
                                    </td>
                                    <td>
                                        @if(!empty($transitions[$exchange->status]))
                                            <form action="{{ route($routePrefix.'.status') }}" method="post" class="d-flex flex-column gap-2">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $exchange->id }}">
                                                <input type="text" name="note" class="form-control form-control-sm" maxlength="1000" placeholder="{{ translate('Note for customer (optional)') }}">
                                                <div class="d-flex gap-2 flex-wrap">
                                                    @foreach($transitions[$exchange->status] as $nextStatus)
                                                        <button type="submit" name="status" value="{{ $nextStatus }}"
                                                                class="btn btn-sm {{ $nextStatus === 'rejected' ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                            {{ $actionLabels[$nextStatus] ?? translate(ucfirst($nextStatus)) }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </form>
                                        @else
                                            <span class="fs-12 text-muted">{{ translate('No further action') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            {{ $exchanges->links() }}
                        </div>
                    </div>
                    @if(count($exchanges) == 0)
                        @include('layouts.admin.partials._empty-state-svg', ['text' => 'no_data_found'], ['image' => 'default'])
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
