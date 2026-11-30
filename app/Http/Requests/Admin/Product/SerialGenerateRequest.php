<?php

namespace App\Http\Requests\Admin\Product;

use App\Http\Requests\BaseRequest;
use App\Services\New\ProductSerialService;

class SerialGenerateRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'quantity' => 'required|integer|min:1|max:'.ProductSerialService::MAX_GENERATE_QUANTITY,
            'batch' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => translate(':field is required', ['field' => translate('Quantity')]),
            'quantity.max' => translate('You can generate up to :max serials at a time', ['max' => ProductSerialService::MAX_GENERATE_QUANTITY]),
        ];
    }
}
