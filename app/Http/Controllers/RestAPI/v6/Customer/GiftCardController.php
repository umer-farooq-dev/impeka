<?php

namespace App\Http\Controllers\RestAPI\v6\Customer;

use App\Http\Controllers\RestAPI\v6\BaseApiController;
use App\Services\New\GiftCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GiftCardController extends BaseApiController
{
    public function __construct(private readonly GiftCardService $giftCardService) {}

    public function redeem(Request $request): JsonResponse
    {
        $request->validate(['code' => 'required|string|max:40']);

        $result = $this->giftCardService->redeem(code: $request['code'], customerId: (int) $request->user()->id);
        $content = [
            'result' => $result['result'],
            'message' => $this->giftCardService->resultMessage($result),
            'wallet_balance' => (float) $request->user()->fresh()->wallet_balance,
        ];

        return $result['result'] === GiftCardService::RESULT_REDEEMED
            ? $this->responseFormatter(config: config('response.data_updated'), content: $content)
            : $this->responseFormatter(config: config('response.invalid_request'), content: $content);
    }
}
