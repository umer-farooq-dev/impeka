<?php

namespace App\Http\Controllers\Vendor\Order;

use App\Http\Controllers\BaseController;
use App\Services\New\ExchangeRequestService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExchangeRequestController extends BaseController
{
    public function __construct(private readonly ExchangeRequestService $exchangeRequestService) {}

    public function index(?Request $request, ?string $type = null): View
    {
        $status = in_array($request['status'], ExchangeRequestService::STATUSES, true) ? $request['status'] : null;
        $scope = $this->scope();

        return view('admin-views.order.exchange-requests', [
            'layout' => 'layouts.vendor.app',
            'routePrefix' => 'vendor.retail.exchange-requests',
            'exchanges' => $this->exchangeRequestService->getList(
                searchValue: $request['searchValue'],
                dataLimit: getWebConfig(name: 'pagination_limit'),
                filters: ['status' => $status, ...$scope],
            ),
            'statusCounts' => $this->exchangeRequestService->getStatusCounts(filters: $scope),
            'status' => $status,
            'searchValue' => $request['searchValue'],
            'transitions' => ExchangeRequestService::TRANSITIONS,
            'orderRoute' => 'vendor.retail.orders.details',
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $request->validate([
            'id' => 'required|integer',
            'status' => ['required', Rule::in(ExchangeRequestService::STATUSES)],
            'note' => 'nullable|string|max:1000',
        ]);

        $exchange = $this->exchangeRequestService->updateStatus(id: $request['id'], status: $request['status'], note: $request['note'], changedBy: 'seller', scope: $this->scope());
        $exchange !== null
            ? ToastMagic::success(translate(':item updated successfully', ['item' => translate('Exchange request')]))
            : ToastMagic::error(translate('This status change is not allowed'));

        return back();
    }

    private function scope(): array
    {
        return ['seller_is' => 'seller', 'seller_id' => (int) auth('seller')->id()];
    }
}
