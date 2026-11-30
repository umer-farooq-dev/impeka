<?php

namespace App\Http\Requests\Admin\Product;

use App\Http\Requests\BaseRequest;
use App\Services\New\ProductSerialService;
use Illuminate\Validation\Rule;

class AuthenticitySettingsRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'status' => 'nullable|boolean',
            'serial_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'require_security_code' => 'nullable|boolean',
            'suspicious_scan_limit' => 'required|integer|min:1|max:1000',
            'auto_assign_on_order' => 'nullable|boolean',
            'owner_display' => ['required', Rule::in(ProductSerialService::OWNER_DISPLAYS)],
        ];
    }

    public function messages(): array
    {
        return [
            'serial_prefix.required' => translate(':field is required', ['field' => translate('Serial Prefix')]),
            'serial_prefix.regex' => translate('Serial prefix can contain only letters and numbers'),
            'suspicious_scan_limit.required' => translate(':field is required', ['field' => translate('Suspicious Scan Limit')]),
        ];
    }
}
