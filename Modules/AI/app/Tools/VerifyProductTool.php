<?php

namespace Modules\AI\app\Tools;

use App\Services\New\ProductSerialService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class VerifyProductTool implements Tool
{
    public function __construct(private readonly ProductSerialService $productSerialService) {}

    public function name(): string
    {
        return 'verify_product';
    }

    public function description(): string
    {
        return 'Check whether a product is genuine using the serial number on its authenticity card'
            .($this->productSerialService->securityCodeRequired() ? ' and the security code under the scratch label. Ask for BOTH before calling.' : '. Ask for the serial number before calling.')
            .' Report only the result this tool returns; never declare a product genuine or fake on your own.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'serial_number' => $schema->string()->description('Serial number exactly as printed on the authenticity card, e.g. IMP-2026-7KQ2M9XA.')->required(),
            'security_code' => $schema->string()->description('Hidden security code from the scratch label.'),
        ];
    }

    public function handle(Request $request): string
    {
        if (! $this->productSerialService->isEnabled()) {
            return json_encode(['status' => 'unavailable', 'message' => 'Product verification is not available right now.']);
        }

        $verification = $this->productSerialService->verify(
            serialNumber: (string) $request->string('serial_number'),
            token: null,
            securityCode: (string) $request->string('security_code'),
            source: 'ai',
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        $serial = $verification['result'] === ProductSerialService::RESULT_AUTHENTIC ? $verification['serial'] : null;

        return json_encode([
            'result' => $verification['result'],
            'meaning' => [
                ProductSerialService::RESULT_AUTHENTIC => 'Genuine product.',
                ProductSerialService::RESULT_NOT_FOUND => 'Serial number not found. Ask the customer to check it, or contact support.',
                ProductSerialService::RESULT_INVALID_CODE => 'The security code does not match. Ask the customer to check it.',
                ProductSerialService::RESULT_INACTIVE => 'This serial is not activated yet. Suggest contacting support.',
                ProductSerialService::RESULT_REVOKED => 'This serial is no longer valid. Suggest contacting support.',
            ][$verification['result']] ?? 'Could not verify.',
            'product_name' => $serial?->product?->name,
            'issued_on' => $serial?->created_at?->toDateString(),
            'previous_verifications' => $serial !== null ? $verification['previous_verifications'] : null,
            'verify_page' => route('authenticity.index'),
        ]);
    }
}
