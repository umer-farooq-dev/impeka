{{-- Bag serial numbers on the product form: scan or paste the printed serials that arrived on the bags. --}}
@php($serialService = app(\App\Services\New\ProductSerialService::class))
@if($serialService->isEnabled())
    @php($editProduct = $product ?? null)
    @php($productSerials = $editProduct?->id ? $serialService->getProductSerials(productId: (int) $editProduct->id) : collect())
    <div class="mt-3">
        <div class="card">
            <div class="card-header border-0 pb-0">
                <h2 class="mb-1">{{ translate('Bag Serial Numbers') }}</h2>
                <p class="fs-12 mb-0">{{ translate('Scan or type the serial numbers printed on the bags you received. Each serial belongs to one bag and is given to the customer who buys it.') }}</p>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-5">
                        <label class="form-label" for="bag-serial-numbers">{{ translate('Add serial numbers') }} @if(! $editProduct?->id)<span class="text-danger">*</span>@endif</label>
                        <textarea class="form-control" name="bag_serial_numbers" id="bag-serial-numbers" rows="5"
                                  placeholder="{{ $serialService->settings()['serial_prefix'] }}-{{ now()->format('Y') }}-7KQ2M9XA"></textarea>
                        <p class="fs-12 mb-0 mt-1">{{ translate('One serial per line. A barcode scanner works here too. Required for physical products; the serials become part of this product.') }}</p>
                    </div>
                    <div class="col-lg-7">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="form-label mb-0">{{ translate('Serials on this product') }}</span>
                            <span class="fs-12">
                                {{ translate('In stock') }}: <strong>{{ $productSerials->whereNull('order_id')->count() }}</strong>
                                · {{ translate('Sold') }}: <strong>{{ $productSerials->whereNotNull('order_id')->count() }}</strong>
                            </span>
                        </div>
                        @if($productSerials->isEmpty())
                            <div class="border rounded p-3 fs-12 text-center">{{ translate('No serial numbers added yet') }}</div>
                        @else
                            <div class="table-responsive border rounded max-h-300 overflow-auto">
                                <table class="table table-borderless table-sm align-middle mb-0">
                                    <thead>
                                    <tr class="fs-12">
                                        <th>{{ translate('Serial Number') }}</th>
                                        <th>{{ translate('Status') }}</th>
                                        <th class="text-center">{{ translate('Remove') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($productSerials as $productSerial)
                                        <tr>
                                            <td class="fw-semibold">{{ $productSerial->serial_number }}</td>
                                            <td class="fs-12">
                                                @if($productSerial->order_id)
                                                    <span class="badge text-bg-info badge-info">{{ translate('Sold') }}</span>
                                                    {{ translate('Order') }} #{{ $productSerial->order_id }}
                                                @else
                                                    <span class="badge text-bg-success badge-success">{{ translate('In stock') }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if(! $productSerial->order_id)
                                                    <input class="form-check-input" type="checkbox" name="detach_serial_ids[]" value="{{ $productSerial->id }}" aria-label="{{ translate('Remove') }}">
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
