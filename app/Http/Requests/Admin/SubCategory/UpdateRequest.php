<?php

namespace App\Http\Requests\Admin\SubCategory;

use App\Http\Requests\BaseRequest;
use App\Services\New\CategoryService;
use Illuminate\Validation\Validator;

class UpdateRequest extends BaseRequest
{
    protected $stopOnFirstFailure = false;

    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    public function rules(): array
    {
        return [
            'name' => [
                'required',
            ],
            'name.*' => ['nullable', 'string', 'max:'.CategoryService::NAME_MAX_LENGTH],
            'image' => getRulesStringForImageValidation(
                rules: ['nullable'],
                skipMimes: ['.svg'],
                maxSize: getFileUploadMaxSize(unit: 'kb'),
            ),
            'size_guide_image' => getRulesStringForImageValidation(
                rules: ['nullable', 'image'],
                skipMimes: ['.svg'],
                maxSize: getFileUploadMaxSize(unit: 'kb'),
                isDisallowed: true
            ),
            'remove_size_guide_image' => 'nullable|boolean',
            'size_chart' => 'nullable|array|max:8',
            'size_chart.*.size' => 'nullable|string|max:20',
            'priority' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => translate(':field is required', ['field' => translate('Category Name')]),
            'name.*.max' => translate('Category name must not be longer than :max characters', ['max' => CategoryService::NAME_MAX_LENGTH]),
            'image.mimes' => translate('Category image must be').getFileUploadFormats(skip: '.svg', asMessage: 'true'),
            'size_guide_image.mimes' => translate('Size guide image must be').getFileUploadFormats(skip: '.svg', asMessage: 'true'),
            'size_guide_image.max' => translate('Size guide image must not exceed').getFileUploadMaxSize().'MB',
            'image.max' => translate('Category image must not exceed').getFileUploadMaxSize().'MB',
            'priority.required' => translate(':field is required', ['field' => translate('Category priority')]),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ($this->submittedLocaleValues() as $index => $submitted) {
                    $isDuplicate = $this->categoryService->isDuplicateName(
                        name: $submitted['value'],
                        position: (int) ($this['position'] ?? 1),
                        parentId: $this['parent_id'] ?? null,
                        excludeId: $this['id'],
                        locale: $submitted['locale'],
                    );

                    if ($isDuplicate) {
                        $validator->errors()->add('name.'.$index, $this->nameTakenMessage(locale: $submitted['locale']));
                    }
                }
            },
        ];
    }
}
