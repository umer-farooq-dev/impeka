<?php

namespace App\Http\Controllers\Web\v6;

use App\Http\Controllers\Controller;
use App\Models\OrderDetail;
use App\Services\New\ExchangeRequestService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExchangeController extends Controller
{
    public function __construct(private readonly ExchangeRequestService $exchangeRequestService) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'order_details_id' => 'required|integer',
            'reason' => 'required|string|max:1000',
            'preferred_option' => 'nullable|string|max:255',
        ], [
            'reason.required' => translate(':field is required', ['field' => translate('Reason')]),
        ]);

        $customerId = (int) auth('customer')->id();
        $orderDetail = OrderDetail::query()
            ->with('order')
            ->whereHas('order', fn (Builder $order) => $order->where('customer_id', $customerId)->where('is_guest', 0))
            ->find($request['order_details_id']);

        if ($orderDetail === null) {
            ToastMagic::error(translate('Not found'));

            return back();
        }

        $blocker = $this->exchangeRequestService->getBlocker(orderDetail: $orderDetail, orderStatus: (string) $orderDetail->order?->order_status);

        if ($blocker !== null) {
            ToastMagic::error($this->exchangeRequestService->blockerMessage(blocker: $blocker));

            return back();
        }

        $this->exchangeRequestService->create(
            orderDetail: $orderDetail,
            customerId: $customerId,
            reason: $request['reason'],
            preferredOption: $request['preferred_option'],
        );

        ToastMagic::success(translate('Exchange request submitted'));

        return back();
    }
}
