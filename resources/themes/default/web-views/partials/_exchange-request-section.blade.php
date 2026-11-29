@php($exchangeService = app(\App\Services\New\ExchangeRequestService::class))
@if($exchangeService->settings()['status'] && $order->order_type == 'default_type' && $order->order_status == 'delivered' && !$order->is_guest)
    @php($exchanges = $exchangeService->getLatestByOrderDetails($order->details->pluck('id')->all()))
    @php($statusClasses = ['pending' => 'warning', 'approved' => 'info', 'rejected' => 'danger', 'completed' => 'success'])
    <div class="card border-0 box-shadow-lg mt-3">
        <div class="card-body">
            <h6 class="fw-bold mb-1">{{ translate('Exchange') }}</h6>
            <p class="fs-12 text-muted mb-3">
                {{ translate('Need a different size or colour? Request an exchange within :days days of delivery.', ['days' => $exchangeService->settings()['day_limit']]) }}
            </p>
            @foreach($order->details as $detail)
                @php($productInfo = json_decode($detail->product_details, true))
                @php($exchange = $exchanges[$detail->id] ?? null)
                @php($blocker = $exchange ? null : $exchangeService->getBlocker($detail, $order->order_status))
                @if($exchange || $blocker === null)
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="fw-semibold">{{ $detail->product?->name ?? ($productInfo['name'] ?? translate('Product')) }}</div>
                            @if($exchange)
                                <span class="badge badge-{{ $statusClasses[$exchange->status] ?? 'secondary' }} bg-{{ $statusClasses[$exchange->status] ?? 'secondary' }}">{{ translate(ucfirst($exchange->status)) }}</span>
                            @endif
                        </div>
                        @if($exchange)
                            <div class="fs-12 mt-2">{{ translate('Reason') }}: {{ $exchange->reason }}</div>
                            @if($exchange->preferred_option)
                                <div class="fs-12">{{ translate('Preferred size or colour') }}: {{ $exchange->preferred_option }}</div>
                            @endif
                            @if($exchange->note)
                                <div class="fs-12">{{ translate('Note from store') }}: {{ $exchange->note }}</div>
                            @endif
                        @else
                            <details class="mt-2">
                                <summary class="btn btn-sm btn-outline-primary">{{ translate('Request Exchange') }}</summary>
                                <form action="{{ route('exchange-store') }}" method="post" class="mt-3">
                                    @csrf
                                    <input type="hidden" name="order_details_id" value="{{ $detail->id }}">
                                    <div class="form-group mb-2">
                                        <label class="fs-12" for="exchange-reason-{{ $detail->id }}">{{ translate('Reason') }} <span class="text-danger">*</span></label>
                                        <textarea class="form-control" name="reason" id="exchange-reason-{{ $detail->id }}" rows="2" maxlength="1000" required></textarea>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="fs-12" for="exchange-option-{{ $detail->id }}">{{ translate('Preferred size or colour') }}</label>
                                        <input type="text" class="form-control" name="preferred_option" id="exchange-option-{{ $detail->id }}" maxlength="255"
                                               placeholder="{{ translate('Ex: Size M, Ivory') }}">
                                    </div>
                                    <button type="submit" class="btn btn--primary btn-sm">{{ translate('Submit') }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    </div>
@endif
