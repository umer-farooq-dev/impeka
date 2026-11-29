<?php

namespace App\Http\Controllers\RestAPI\v6\Customer;

use App\Http\Controllers\RestAPI\v6\BaseApiController;
use App\Models\ExchangeRequest;
use App\Models\OrderDetail;
use App\Services\New\ExchangeRequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExchangeRequestController extends BaseApiController
{
    public function __construct(private readonly ExchangeRequestService $exchangeRequestService) {}

    public function getList(Request $request): JsonResponse
    {
        $exchanges = $this->exchangeRequestService->getList(
            dataLimit: (int) ($request['limit'] ?? DEFAULT_DATA_LIMIT),
            page: (int) ($request['offset'] ?? 1),
            filters: ['customer_id' => (int) $request->user()->id],
        );

        return $this->responseFormatter(config: config('response.data_fetched'), content: [
            'total_size' => $exchanges->total(),
            'limit' => $exchanges->perPage(),
            'offset' => $exchanges->currentPage(),
            'settings' => $this->exchangeRequestService->settings(),
            'exchanges' => collect($exchanges->items())->map(fn (ExchangeRequest $exchange): array => $this->format($exchange))->values(),
        ]);
    }

    public function getEligibility(Request $request, int|string $orderDetailId): JsonResponse
    {
        $orderDetail = $this->findOwnOrderDetail(request: $request, orderDetailId: $orderDetailId);

        if ($orderDetail === null) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        $blocker = $this->exchangeRequestService->getBlocker(orderDetail: $orderDetail, orderStatus: (string) $orderDetail->order?->order_status);

        return $this->responseFormatter(config: config('response.data_fetched'), content: [
            'eligible' => $blocker === null,
            'reason' => $blocker,
            'message' => $blocker !== null ? $this->exchangeRequestService->blockerMessage(blocker: $blocker) : null,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'order_details_id' => 'required|integer',
            'reason' => 'required|string|max:1000',
            'preferred_option' => 'nullable|string|max:255',
        ]);

        $orderDetail = $this->findOwnOrderDetail(request: $request, orderDetailId: $request['order_details_id']);

        if ($orderDetail === null) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        $blocker = $this->exchangeRequestService->getBlocker(orderDetail: $orderDetail, orderStatus: (string) $orderDetail->order?->order_status);

        if ($blocker !== null) {
            return $this->responseFormatter(config: config('response.invalid_request'), errors: [['code' => $blocker, 'message' => $this->exchangeRequestService->blockerMessage(blocker: $blocker)]]);
        }

        $exchange = $this->exchangeRequestService->create(
            orderDetail: $orderDetail,
            customerId: (int) $request->user()->id,
            reason: $request['reason'],
            preferredOption: $request['preferred_option'],
        );

        return $this->responseFormatter(config: config('response.created_201'), content: $this->format($exchange));
    }

    private function findOwnOrderDetail(Request $request, int|string $orderDetailId): ?OrderDetail
    {
        return OrderDetail::query()
            ->with('order')
            ->whereHas('order', fn (Builder $order) => $order->where('customer_id', $request->user()->id)->where('is_guest', 0))
            ->find($orderDetailId);
    }

    private function format(ExchangeRequest $exchange): array
    {
        return [
            'id' => $exchange->id,
            'order_id' => $exchange->order_id,
            'order_details_id' => $exchange->order_details_id,
            'product_id' => $exchange->product_id,
            'product_name' => $exchange->product?->name,
            'reason' => $exchange->reason,
            'preferred_option' => $exchange->preferred_option,
            'status' => $exchange->status,
            'note' => $exchange->note,
            'created_at' => $exchange->created_at?->toIso8601String(),
            'updated_at' => $exchange->updated_at?->toIso8601String(),
        ];
    }
}
