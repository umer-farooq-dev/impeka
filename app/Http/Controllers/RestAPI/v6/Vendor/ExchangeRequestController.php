<?php

namespace App\Http\Controllers\RestAPI\v6\Vendor;

use App\Http\Controllers\RestAPI\v6\BaseApiController;
use App\Models\ExchangeRequest;
use App\Services\New\ExchangeRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExchangeRequestController extends BaseApiController
{
    public function __construct(private readonly ExchangeRequestService $exchangeRequestService) {}

    public function getList(Request $request): JsonResponse
    {
        $scope = $this->scope($request);
        $exchanges = $this->exchangeRequestService->getList(
            searchValue: $request['search'],
            dataLimit: (int) ($request['limit'] ?? DEFAULT_DATA_LIMIT),
            page: (int) ($request['offset'] ?? 1),
            filters: ['status' => in_array($request['status'], ExchangeRequestService::STATUSES, true) ? $request['status'] : null, ...$scope],
        );

        return $this->responseFormatter(config: config('response.data_fetched'), content: [
            'total_size' => $exchanges->total(),
            'limit' => $exchanges->perPage(),
            'offset' => $exchanges->currentPage(),
            'status_counts' => $this->exchangeRequestService->getStatusCounts(filters: $scope),
            'exchanges' => collect($exchanges->items())->map(fn (ExchangeRequest $exchange): array => [
                'id' => $exchange->id,
                'order_id' => $exchange->order_id,
                'order_details_id' => $exchange->order_details_id,
                'product_name' => $exchange->product?->name,
                'customer_name' => trim(($exchange->customer?->f_name ?? '').' '.($exchange->customer?->l_name ?? '')),
                'reason' => $exchange->reason,
                'preferred_option' => $exchange->preferred_option,
                'status' => $exchange->status,
                'next_statuses' => ExchangeRequestService::TRANSITIONS[$exchange->status] ?? [],
                'note' => $exchange->note,
                'created_at' => $exchange->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function updateStatus(Request $request, int|string $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', Rule::in(ExchangeRequestService::STATUSES)],
            'note' => 'nullable|string|max:1000',
        ]);

        $exchange = $this->exchangeRequestService->updateStatus(id: $id, status: $request['status'], note: $request['note'], changedBy: 'seller', scope: $this->scope($request));

        return $exchange === null
            ? $this->responseFormatter(config: config('response.invalid_request'))
            : $this->responseFormatter(config: config('response.data_updated'), content: ['id' => $exchange->id, 'status' => $exchange->status]);
    }

    private function scope(Request $request): array
    {
        return ['seller_is' => 'seller', 'seller_id' => (int) $request->attributes->get('seller')?->id];
    }
}
