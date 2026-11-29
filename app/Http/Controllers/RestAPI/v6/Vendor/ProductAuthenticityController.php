<?php

namespace App\Http\Controllers\RestAPI\v6\Vendor;

use App\Http\Controllers\RestAPI\v6\BaseApiController;
use App\Http\Requests\Admin\Product\SerialGenerateRequest;
use App\Models\ProductSerial;
use App\Services\New\ProductSerialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductAuthenticityController extends BaseApiController
{
    public function __construct(private readonly ProductSerialService $productSerialService) {}

    public function getList(Request $request): JsonResponse
    {
        $shopId = $this->shopId($request);
        $serials = $this->productSerialService->getList(
            searchValue: $request['search'],
            dataLimit: (int) ($request['limit'] ?? DEFAULT_DATA_LIMIT),
            page: (int) ($request['offset'] ?? 1),
            filters: [
                'status' => in_array($request['status'], ProductSerialService::STATUSES, true) ? $request['status'] : null,
                'product_id' => $request['product_id'] ? (int) $request['product_id'] : null,
                'batch' => $request['batch'],
                'flagged' => $request['flagged'] ? 1 : null,
                'shop_id' => $shopId,
            ],
        );

        return $this->responseFormatter(config: config('response.data_fetched'), content: [
            'total_size' => $serials->total(),
            'limit' => $serials->perPage(),
            'offset' => $serials->currentPage(),
            'stats' => $this->productSerialService->getStats(shopId: $shopId),
            'serials' => collect($serials->items())->map(fn (ProductSerial $serial): array => $this->format($serial))->values(),
        ]);
    }

    public function generate(SerialGenerateRequest $request): JsonResponse
    {
        $shopId = $this->shopId($request);

        if (! array_key_exists((int) $request['product_id'], $this->productSerialService->getProductOptions(shopId: $shopId))) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        $serials = $this->productSerialService->generate(
            productId: (int) $request['product_id'],
            quantity: (int) $request['quantity'],
            batch: $request['batch'],
            activate: $request->boolean('activate'),
            addedBy: 'seller',
            shopId: $shopId,
        );

        return $this->responseFormatter(config: config('response.created_201'), content: [
            'serials' => $serials->map(fn (ProductSerial $serial): array => $this->format($serial, withSecrets: true))->values(),
        ]);
    }

    public function updateStatus(Request $request, string|int $id): JsonResponse
    {
        $request->validate(['status' => ['required', Rule::in(ProductSerialService::STATUSES)]]);

        $serial = $this->productSerialService->updateStatus(id: $id, status: $request['status'], shopId: $this->shopId($request));

        return $serial === null
            ? $this->responseFormatter(config: config('response.not_found_404'))
            : $this->responseFormatter(config: config('response.data_updated'), content: $this->format($serial));
    }

    private function shopId(Request $request): int
    {
        return (int) ($request->attributes->get('seller')?->shop?->id ?? 0);
    }

    private function format(ProductSerial $serial, bool $withSecrets = false): array
    {
        return [
            'id' => $serial->id,
            'product_id' => $serial->product_id,
            'product_name' => $serial->product?->name,
            'serial_number' => $serial->serial_number,
            'batch' => $serial->batch,
            'status' => $serial->status,
            'is_flagged' => $serial->is_flagged,
            'verification_count' => $serial->verification_count,
            'first_verified_at' => $serial->first_verified_at?->toIso8601String(),
            'last_verified_at' => $serial->last_verified_at?->toIso8601String(),
            'created_at' => $serial->created_at?->toIso8601String(),
            ...($withSecrets ? [
                'security_code' => $serial->security_code,
                'verification_url' => route('authenticity.token', ['token' => $serial->token]),
            ] : []),
        ];
    }
}
