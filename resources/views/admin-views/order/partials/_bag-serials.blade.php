{{-- Bag serials packed for each order line. Serials are given out automatically when the order is placed; staff can change them while packing. --}}
@php($serialService = app(\App\Services\New\ProductSerialService::class))
@php($serialLines = $serialService->isEnabled() ? $order->details->filter(fn ($detail) => $detail->product_id && ($detail->productAllStatus?->product_type ?? 'physical') === 'physical') : collect())
@if($serialLines->isNotEmpty())
    @php($canEditSerials = ! in_array($order->order_status, \App\Services\New\ProductSerialService::RELEASE_ORDER_STATUSES, true))
    <div>
        <label class="form-label fw-bold font-weight-bold mb-2 text-capitalize">{{ translate('Bag serial numbers') }}</label>
        <div class="d-flex flex-column gap-2">
            @foreach($serialLines as $serialLine)
                @php($assignedSerials = $serialLine->productSerials()->orderBy('id')->get(['id', 'serial_number']))
                @php($availableSerials = $canEditSerials ? $serialService->getAvailableForProduct(productId: (int) $serialLine->product_id) : collect())
                <div class="border rounded p-2">
                    <div class="fs-12 fw-semibold text-dark mb-1">{{ \Illuminate\Support\Str::limit($serialLine->productAllStatus?->name ?? json_decode($serialLine->product_details, true)['name'] ?? '', 40) }} × {{ $serialLine->qty }}</div>
                    @if($canEditSerials)
                        <form action="{{ $serialRoute }}" method="post" class="d-flex flex-column gap-1">
                            @csrf
                            <input type="hidden" name="order_detail_id" value="{{ $serialLine->id }}">
                            @for($slot = 0; $slot < (int) $serialLine->qty; $slot++)
                                @php($currentSerial = $assignedSerials->get($slot))
                                <div class="select-wrapper">
                                    <select name="serial_ids[]" class="form-select form-control form-control-sm" aria-label="{{ translate('Serial Number') }}">
                                        <option value="">{{ translate('Not assigned') }}</option>
                                        @if($currentSerial)
                                            <option value="{{ $currentSerial->id }}" selected>{{ $currentSerial->serial_number }}</option>
                                        @endif
                                        @foreach($availableSerials as $availableSerial)
                                            <option value="{{ $availableSerial->id }}">{{ $availableSerial->serial_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endfor
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fs-12">{{ translate('In stock') }}: {{ $availableSerials->count() }}</span>
                                <button type="submit" class="btn btn-sm btn-primary">{{ translate('Save') }}</button>
                            </div>
                        </form>
                    @else
                        <div class="fs-12">{{ $assignedSerials->pluck('serial_number')->implode(', ') ?: translate('Not assigned') }}</div>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="fs-12 mt-1 mb-0">{{ translate('Pack the bag that carries this serial. The serial is registered to the customer and shown when anyone checks it.') }}</p>
    </div>
@endif
