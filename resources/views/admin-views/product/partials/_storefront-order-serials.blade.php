{{-- Shared by both storefront themes: the bag serials registered to the customer for this order. Uses Bootstrap utility classes only. --}}
@php($orderSerials = (getWebConfig(name: 'product_authenticity_setup')['status'] ?? false) ? \App\Models\ProductSerial::query()->with('product:id,name')->where('order_id', $order->id)->orderBy('id')->get(['id', 'product_id', 'serial_number']) : collect())
@if($orderSerials->isNotEmpty())
    <div class="border rounded p-3 mb-3">
        <div class="fw-bold mb-1">{{ translate('Your bag serial numbers') }}</div>
        <p class="fs-12 mb-2">{{ translate('These bags are registered to you. Anyone can check the serial to see that the bag is genuine and who owns it.') }}</p>
        <div class="d-flex flex-column gap-1">
            @foreach($orderSerials as $orderSerial)
                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap fs-14">
                    <span>{{ $orderSerial->product?->name }}</span>
                    <a href="{{ route('authenticity.index', ['serial' => $orderSerial->serial_number]) }}" class="fw-semibold text-decoration-underline">{{ $orderSerial->serial_number }}</a>
                </div>
            @endforeach
        </div>
    </div>
@endif
