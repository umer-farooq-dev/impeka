<?php

namespace App\Http\Controllers\Vendor\Product;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\Product\SerialGenerateRequest;
use App\Services\New\ProductSerialService;
use App\Services\New\ShopService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductAuthenticityController extends BaseController
{
    private const ROUTE_PREFIX = 'vendor.retail.product-authenticity';

    private const LAYOUT = 'layouts.vendor.app';

    public function __construct(
        private readonly ProductSerialService $productSerialService,
        private readonly ShopService $shopService,
    ) {}

    public function index(?Request $request, ?string $type = null): View
    {
        $shopId = $this->getShopId();
        $filters = [
            'status' => in_array($request['status'], ProductSerialService::STATUSES, true) ? $request['status'] : null,
            'product_id' => $request['product_id'] ? (int) $request['product_id'] : null,
            'batch' => $request['batch'],
            'flagged' => $request['flagged'] ? 1 : null,
        ];

        return view('admin-views.product.authenticity', [
            'layout' => self::LAYOUT,
            'routePrefix' => self::ROUTE_PREFIX,
            'showSettings' => false,
            'serials' => $this->productSerialService->getList(
                searchValue: $request['searchValue'],
                dataLimit: getWebConfig(name: 'pagination_limit'),
                filters: [...$filters, 'shop_id' => $shopId],
            ),
            'filters' => $filters,
            'searchValue' => $request['searchValue'],
            'stats' => $this->productSerialService->getStats(shopId: $shopId),
            'batches' => $this->productSerialService->getBatches(shopId: $shopId),
            'productOptions' => $this->productSerialService->getProductOptions(shopId: $shopId),
            'settings' => $this->productSerialService->settings(),
            'statuses' => ProductSerialService::STATUSES,
            'maxQuantity' => ProductSerialService::MAX_GENERATE_QUANTITY,
        ]);
    }

    public function generate(SerialGenerateRequest $request): RedirectResponse
    {
        $shopId = $this->getShopId();

        if (! array_key_exists((int) $request['product_id'], $this->productSerialService->getProductOptions(shopId: $shopId))) {
            ToastMagic::error(translate('Please select a product'));

            return back();
        }

        $serials = $this->productSerialService->generate(
            productId: (int) $request['product_id'],
            quantity: (int) $request['quantity'],
            batch: $request['batch'],
            activate: $request->boolean('activate'),
            addedBy: 'seller',
            shopId: $shopId,
        );

        ToastMagic::success(translate(':count serial numbers generated', ['count' => $serials->count()]));

        return redirect()->route(self::ROUTE_PREFIX.'.index', array_filter(['batch' => $serials->first()?->batch, 'product_id' => (int) $request['product_id']]));
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
            'status' => ['required', Rule::in(ProductSerialService::STATUSES)],
        ]);

        $serial = $this->productSerialService->updateStatus(id: $request['id'], status: $request['status'], shopId: $this->getShopId());
        $serial !== null
            ? ToastMagic::success(translate(':item updated successfully', ['item' => translate('Status')]))
            : ToastMagic::error(translate('Not found'));

        return back();
    }

    public function updateFlag(Request $request): RedirectResponse
    {
        $request->validate(['id' => 'required|integer', 'flagged' => 'required|boolean']);

        $serial = $this->productSerialService->updateFlag(id: $request['id'], flagged: $request->boolean('flagged'), shopId: $this->getShopId());
        $serial !== null
            ? ToastMagic::success(translate(':item updated successfully', ['item' => translate('Flag')]))
            : ToastMagic::error(translate('Not found'));

        return back();
    }

    public function getScans(string|int $id): View
    {
        $serial = $this->productSerialService->find(id: $id, relations: ['product'], shopId: $this->getShopId());
        abort_if($serial === null, 404);

        return view('admin-views.product.authenticity-scans', [
            'layout' => self::LAYOUT,
            'routePrefix' => self::ROUTE_PREFIX,
            'serial' => $serial,
            'scans' => $this->productSerialService->getScans(serialId: $serial->id),
        ]);
    }

    public function print(Request $request): View
    {
        $request->validate(['ids' => 'required|array|max:'.ProductSerialService::MAX_GENERATE_QUANTITY, 'ids.*' => 'integer']);

        return view('admin-views.product.authenticity-print', [
            'layout' => self::LAYOUT,
            'serials' => $this->productSerialService->getForPrint(ids: $request['ids'], shopId: $this->getShopId()),
            'requireSecurityCode' => $this->productSerialService->securityCodeRequired(),
        ]);
    }

    private function getShopId(): int
    {
        return (int) ($this->shopService->findBy(params: ['seller_id' => auth('seller')->id()])?->id ?? 0);
    }
}
