@if($fulfillmentStagesEnabled ?? false)
    @php($stageLabels = ['quality_check' => translate('Quality Check'), 'packed' => translate('Packed'), 'shipped' => translate('Shipped')])
    <div>
        <label class="form-label fw-bold font-weight-bold mb-2 text-capitalize" for="fulfillment-stage">{{ translate('Fulfillment stage') }}</label>
        @if(in_array($order->order_status, $fulfillmentStageOrderStatuses, true))
            <form action="{{ $stageRoute }}" method="post" class="d-flex gap-2">
                @csrf
                <input type="hidden" name="id" value="{{ $order->id }}">
                <div class="select-wrapper flex-grow-1">
                    <select name="stage" id="fulfillment-stage" class="form-select form-control">
                        @foreach($fulfillmentStages as $stage)
                            <option value="{{ $stage }}" {{ $currentFulfillmentStage === $stage ? 'selected' : '' }}>{{ $stageLabels[$stage] ?? $stage }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
            </form>
        @else
            <div class="form-control h-auto py-10">
                {{ $currentFulfillmentStage ? ($stageLabels[$currentFulfillmentStage] ?? $currentFulfillmentStage) : translate('Not started') }}
            </div>
        @endif
        <p class="fs-12 mt-1 mb-0">{{ translate('Available while the order status is Packaging. Customers see these steps when tracking the order.') }}</p>
    </div>
@endif
