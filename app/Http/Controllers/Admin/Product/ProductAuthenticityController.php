<?php

namespace App\Http\Controllers\Admin\Product;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\Product\AuthenticitySettingsRequest;
use App\Http\Requests\Admin\Product\SerialGenerateRequest;
use App\Models\Product;
use App\Services\New\BusinessSettingService;
use App\Services\New\ProductSerialService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductAuthenticityController extends BaseController
{
    public function __construct(
        private readonly ProductSerialService $productSerialService,
        private readonly BusinessSettingService $businessSettingService,
    ) {}

    public function index(?Request $request, ?string $type = null): View
    {
        $filters = [
            'status' => in_array($request['status'], ProductSerialService::STATUSES, true) ? $request['status'] : null,
            'product_id' => $request['product_id'] ? (int) $request['product_id'] : null,
            'batch' => $request['batch'],
            'flagged' => $request['flagged'] ? 1 : null,
        ];

        return view('admin-views.product.authenticity', [
            'serials' => $this->productSerialService->getList(
                searchValue: $request['searchValue'],
                dataLimit: getWebConfig(name: 'pagination_limit'),
                filters: $filters,
            ),
            'filters' => $filters,
            'searchValue' => $request['searchValue'],
            'stats' => $this->productSerialService->getStats(),
            'batches' => $this->productSerialService->getBatches(),
            'productOptions' => $this->productSerialService->getProductOptions(),
            'settings' => $this->productSerialService->settings(),
            'statuses' => ProductSerialService::STATUSES,
            'maxQuantity' => ProductSerialService::MAX_GENERATE_QUANTITY,
        ]);
    }

    public function generate(SerialGenerateRequest $request): RedirectResponse
    {
        $product = Product::query()->withoutGlobalScopes()->find($request['product_id']);
        $serials = $this->productSerialService->generate(
            productId: $product->id,
            quantity: (int) $request['quantity'],
            batch: $request['batch'],
            activate: $request->boolean('activate'),
            addedBy: 'admin',
            shopId: $product->shop_id,
        );

        ToastMagic::success(translate(':count serial numbers generated', ['count' => $serials->count()]));

        return redirect()->route('admin.retail.product-authenticity.index', array_filter(['batch' => $serials->first()?->batch, 'product_id' => $product->id]));
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
            'status' => ['required', Rule::in(ProductSerialService::STATUSES)],
        ]);

        $serial = $this->productSerialService->updateStatus(id: $request['id'], status: $request['status']);
        $serial !== null
            ? ToastMagic::success(translate(':item updated successfully', ['item' => translate('Status')]))
            : ToastMagic::error(translate('Not found'));

        return back();
    }

    public function updateFlag(Request $request): RedirectResponse
    {
        $request->validate(['id' => 'required|integer', 'flagged' => 'required|boolean']);

        $serial = $this->productSerialService->updateFlag(id: $request['id'], flagged: $request->boolean('flagged'));
        $serial !== null
            ? ToastMagic::success(translate(':item updated successfully', ['item' => translate('Flag')]))
            : ToastMagic::error(translate('Not found'));

        return back();
    }

    public function getScans(string|int $id): View
    {
        $serial = $this->productSerialService->find(id: $id, relations: ['product']);
        abort_if($serial === null, 404);

        return view('admin-views.product.authenticity-scans', [
            'serial' => $serial,
            'scans' => $this->productSerialService->getScans(serialId: $serial->id),
        ]);
    }

    public function print(Request $request): View
    {
        $request->validate(['ids' => 'required|array|max:'.ProductSerialService::MAX_GENERATE_QUANTITY, 'ids.*' => 'integer']);

        return view('admin-views.product.authenticity-print', [
            'serials' => $this->productSerialService->getForPrint(ids: $request['ids']),
            'requireSecurityCode' => $this->productSerialService->securityCodeRequired(),
        ]);
    }

    public function updateSettings(AuthenticitySettingsRequest $request): RedirectResponse
    {
        $this->businessSettingService->updateOrInsert(
            params: ['type' => ProductSerialService::SETTING_KEY],
            data: ['value' => json_encode([
                'status' => $request->boolean('status') ? 1 : 0,
                'serial_prefix' => strtoupper($request['serial_prefix']),
                'require_security_code' => $request->boolean('require_security_code') ? 1 : 0,
                'suspicious_scan_limit' => (int) $request['suspicious_scan_limit'],
            ])],
        );

        ToastMagic::success(translate('Updated successfully'));

        return back();
    }
}
