<?php

namespace App\Http\Controllers\Web\v6;

use App\Http\Controllers\Controller;
use App\Services\New\ProductSerialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuthenticityController extends Controller
{
    public function __construct(private readonly ProductSerialService $productSerialService) {}

    public function index(Request $request): View
    {
        abort_unless($this->productSerialService->isEnabled(), 404);

        return view(themeViewName(key: 'authenticity'), $this->viewData(serialNumber: $request['serial']));
    }

    public function token(string $token): View
    {
        abort_unless($this->productSerialService->isEnabled(), 404);

        return view(themeViewName(key: 'authenticity'), $this->viewData(token: $token));
    }

    public function verify(Request $request): View
    {
        abort_unless($this->productSerialService->isEnabled(), 404);

        $request->validate([
            'serial_number' => 'required_without:token|nullable|string|max:64',
            'token' => 'nullable|string|max:64',
            'security_code' => 'nullable|string|max:20',
        ]);

        $verification = $this->productSerialService->verify(
            serialNumber: $request['serial_number'],
            token: $request['token'],
            securityCode: $request['security_code'],
            source: 'web',
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return view(themeViewName(key: 'authenticity'), [
            ...$this->viewData(serialNumber: $request['serial_number'], token: $request['token']),
            'verification' => $verification,
        ]);
    }

    private function viewData(?string $serialNumber = null, ?string $token = null): array
    {
        return [
            'serialNumber' => $serialNumber,
            'token' => $token,
            'requireSecurityCode' => $this->productSerialService->securityCodeRequired(),
            'verification' => null,
        ];
    }
}
