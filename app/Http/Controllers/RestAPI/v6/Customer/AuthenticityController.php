<?php

namespace App\Http\Controllers\RestAPI\v6\Customer;

use App\Http\Controllers\RestAPI\v6\BaseApiController;
use App\Services\New\ProductSerialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthenticityController extends BaseApiController
{
    public function __construct(private readonly ProductSerialService $productSerialService) {}

    public function getConfig(): JsonResponse
    {
        return $this->responseFormatter(config: config('response.data_fetched'), content: [
            'status' => $this->productSerialService->isEnabled(),
            'require_security_code' => $this->productSerialService->securityCodeRequired(),
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        if (! $this->productSerialService->isEnabled()) {
            return $this->responseFormatter(config: config('response.not_found_404'));
        }

        $request->validate([
            'serial_number' => 'required_without:token|nullable|string|max:64',
            'token' => 'nullable|string|max:64',
            'security_code' => 'nullable|string|max:20',
        ]);

        $verification = $this->productSerialService->verify(
            serialNumber: $request['serial_number'],
            token: $request['token'],
            securityCode: $request['security_code'],
            source: 'app',
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $serial = $verification['result'] === ProductSerialService::RESULT_AUTHENTIC ? $verification['serial'] : null;

        return $this->responseFormatter(config: config('response.data_fetched'), content: [
            'result' => $verification['result'],
            'is_authentic' => $serial !== null,
            'serial_number' => $serial?->serial_number,
            'batch' => $serial?->batch,
            'issued_at' => $serial?->created_at?->toIso8601String(),
            'first_verified_at' => $serial?->first_verified_at?->toIso8601String(),
            'previous_verifications' => $serial !== null ? $verification['previous_verifications'] : null,
            'product' => $serial?->product ? [
                'id' => $serial->product->id,
                'name' => $serial->product->name,
                'slug' => $serial->product->slug,
                'thumbnail_full_url' => $serial->product->thumbnail_full_url,
            ] : null,
        ]);
    }
}
