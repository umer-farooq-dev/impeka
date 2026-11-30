<?php

namespace App\Http\Controllers\RestAPI\v6\Vendor;

use App\Http\Controllers\RestAPI\v6\BaseApiController;
use App\Http\Requests\Admin\Product\SerialGenerateRequest;
use App\Models\OrderDetail;
use App\Models\Product;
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
                'availability' => in_array($request['availability'], ProductSerialService::AVAILABILITIES, true) ? $request['availability'] : null,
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

        if ($request['product_id'] && ! array_key_exists((int) $request['product_id'], $this->productSerialService->getProductOptions(shopId: $shopId))) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        $serials = $this->productSerialService->generate(
            productId: $request['product_id'] ? (int) $request['product_id'] : null,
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

    /** Add printed serials that arrived on bags to one of the vendor's products. */
    public function attachToProduct(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|integer',
            'serial_numbers' => 'required',
            'detach_serial_ids' => 'nullable|array',
            'detach_serial_ids.*' => 'integer',
        ]);

        $product = Product::query()->withoutGlobalScopes()->where('shop_id', $this->shopId($request))->find($request['product_id']);
        if ($product === null) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        $this->productSerialService->detachFromProduct(product: $product, serialIds: (array) ($request['detach_serial_ids'] ?? []));
        $result = $this->productSerialService->attachToProduct(product: $product, serialNumbers: $request['serial_numbers'], byAdmin: false);

        return $this->responseFormatter(config: config('response.data_updated'), content: [
            ...$result,
            'serials' => $this->productSerialService->getProductSerials(productId: (int) $product->id)->map(fn (ProductSerial $serial): array => $this->format($serial))->values(),
        ]);
    }

    /** Choose the serials packed for one order line. */
    public function updateOrderSerials(Request $request): JsonResponse
    {
        $request->validate([
            'order_detail_id' => 'required|integer',
            'serial_ids' => 'nullable|array',
            'serial_ids.*' => 'integer',
        ]);

        $vendorId = (int) ($request->attributes->get('seller')?->id ?? 0);
        $orderDetail = OrderDetail::query()
            ->where('seller_id', $vendorId)
            ->whereHas('order', fn ($query) => $query->where('seller_is', 'seller'))
            ->find($request['order_detail_id']);

        if ($orderDetail === null) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        if (! $this->productSerialService->syncOrderDetailSerials(orderDetail: $orderDetail, serialIds: (array) $request['serial_ids'], shopId: $this->shopId($request))) {
            return $this->responseFormatter(config: config('response.validation_failed'), content: ['message' => translate('Each serial must belong to this product and must not be sold to another order')]);
        }

        return $this->responseFormatter(config: config('response.data_updated'), content: [
            'serials' => $orderDetail->productSerials()->with('product:id,name')->get()->map(fn (ProductSerial $serial): array => $this->format($serial))->values(),
        ]);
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
            'order_id' => $serial->order_id,
            'order_detail_id' => $serial->order_detail_id,
            'sold_at' => $serial->sold_at?->toIso8601String(),
            'owner_name' => $serial->order_id ? $this->productSerialService->getBuyerName(serial: $serial) : null,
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
