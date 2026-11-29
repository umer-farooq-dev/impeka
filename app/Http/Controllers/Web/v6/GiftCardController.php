<?php

namespace App\Http\Controllers\Web\v6;

use App\Http\Controllers\Controller;
use App\Services\New\GiftCardService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GiftCardController extends Controller
{
    public function __construct(private readonly GiftCardService $giftCardService) {}

    public function redeem(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:40']);

        $result = $this->giftCardService->redeem(code: $request['code'], customerId: (int) auth('customer')->id());
        $result['result'] === GiftCardService::RESULT_REDEEMED
            ? ToastMagic::success($this->giftCardService->resultMessage($result))
            : ToastMagic::error($this->giftCardService->resultMessage($result));

        return back();
    }
}
