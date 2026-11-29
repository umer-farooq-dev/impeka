<?php

namespace App\Http\Requests\Admin\Product;

use App\Http\Requests\BaseRequest;
use App\Services\New\ProductSerialService;

class SerialGenerateRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1|max:'.ProductSerialService::MAX_GENERATE_QUANTITY,
            'batch' => 'nullable|string|max:100',
            'activate' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => translate('Please select a product'),
            'product_id.exists' => translate('Please select a product'),
            'quantity.required' => translate(':field is required', ['field' => translate('Quantity')]),
            'quantity.max' => translate('You can generate up to :max serials at a time', ['max' => ProductSerialService::MAX_GENERATE_QUANTITY]),
        ];
    }
}
