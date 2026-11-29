<?php

namespace App\Http\Controllers\Admin\Customer;

use App\Http\Controllers\BaseController;
use App\Services\New\GiftCardService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GiftCardController extends BaseController
{
    public function __construct(private readonly GiftCardService $giftCardService) {}

    public function index(?Request $request, ?string $type = null): View
    {
        return view('admin-views.customer.gift-cards', [
            'giftCards' => $this->giftCardService->getList(searchValue: $request['searchValue'], status: $request['status'], dataLimit: getWebConfig(name: 'pagination_limit')),
            'statuses' => GiftCardService::STATUSES,
            'status' => $request['status'],
            'searchValue' => $request['searchValue'],
            'walletEnabled' => (int) getWebConfig(name: 'wallet_status') === 1,
            'maxQuantity' => GiftCardService::MAX_GENERATE_QUANTITY,
            'newCodes' => session('gift_card_codes', []),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $request->validate([
            'amount' => 'required|numeric|gt:0',
            'quantity' => 'required|integer|min:1|max:'.GiftCardService::MAX_GENERATE_QUANTITY,
            'expires_at' => 'nullable|date|after_or_equal:today',
            'note' => 'nullable|string|max:255',
        ]);

        $cards = $this->giftCardService->generate(
            amount: (float) $request['amount'],
            quantity: (int) $request['quantity'],
            expiresAt: $request['expires_at'],
            note: $request['note'],
            createdBy: (int) auth('admin')->id(),
        );

        ToastMagic::success(translate(':count gift cards created', ['count' => $cards->count()]));

        return back()->with('gift_card_codes', $cards->pluck('code')->all());
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['id' => 'required|integer']);

        $this->giftCardService->disable(id: (int) $request['id'])
            ? ToastMagic::success(translate(':item updated successfully', ['item' => translate('Gift card')]))
            : ToastMagic::error(translate('Only active gift cards can be disabled'));

        return back();
    }
}
