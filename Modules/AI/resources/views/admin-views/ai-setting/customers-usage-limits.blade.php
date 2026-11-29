@extends('layouts.admin.app')

@section('title', translate('Setup AI Usage Limit For Customers'))

@section('content')
    <div class="content container-fluid">
        <div class="mb-3 mb-sm-20">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <i class="fi fi-sr-microchip-ai text-primary d-flex"></i>
                {{ translate('AI Setup') }}
            </h2>
        </div>

        @include('ai::admin-views.ai-setting._ai-setup-menu')

        <div class="card card-body">
            <form action="{{ route('admin.settings.third-party.ai-setting.customers-usage-limits-update') }}" method="post" class="form-advance-validation form-advance-inputs-validation form-advance-file-validation non-ajax-form-validate" novalidate>
                @csrf
                <div class="view-details-container">
                    <div>
                        <h3 class="mb-1">
                            {{ translate('Customer Limits On Using AI') }}
                        </h3>
                        <p class="mb-0 fs-12">
                            {{ translate('How many times AI can generate data from the customer panel.') }}
                        </p>
                    </div>

                    <div class="mt-3 mt-sm-4">
                        <div class="p-12 p-sm-20 bg-section rounded">
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <div class="form-group mb-3">
                                        <label class="form-label" for="customer_generate_limit">
                                            {{ translate('Limit For Section Wise Data Generation') }}
                                            <span class="tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top"
                                                  aria-label="{{ translate('Set the maximum number of AI generated content requests allowed for customers.') }}"
                                                  data-bs-title="{{ translate('Set the maximum number of AI generated content requests allowed for customers.') }}">
                                                <i class="fi fi-sr-info"></i>
                                            </span>
                                        </label>
                                        <input type="number" id="customer_generate_limit" name="customer_generate_limit"
                                               class="form-control no-negative-symbol" min="0"
                                               value="{{ old('customer_generate_limit', showDemoModeInputValue(value: $AiSetting->customer_generate_limit ?? 0)) }}"
                                               placeholder="{{ translate('Type Data Generate Limit') }}">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group mb-3">
                                        <label class="form-label" for="customer_image_upload_limit">
                                            {{ translate('Limit For Image Based Data Generation') }}
                                            <span class="tooltip-icon" data-bs-toggle="tooltip" data-bs-placement="top"
                                                  aria-label="{{ translate('How many images customers can upload to the AI system.') }}"
                                                  data-bs-title="{{ translate('How many images customers can upload to the AI system.') }}">
                                                <i class="fi fi-sr-info"></i>
                                            </span>
                                        </label>
                                        <input type="number" id="customer_image_upload_limit" name="customer_image_upload_limit"
                                               class="form-control no-negative-symbol" min="0"
                                               value="{{ old('customer_image_upload_limit', showDemoModeInputValue(value: $AiSetting->customer_image_upload_limit ?? 0)) }}"
                                               placeholder="{{ translate('Type Image Upload Limit') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end flex-wrap gap-3 mt-4">
                            <button type="reset" class="btn btn-secondary w-120 px-4">
                                {{ translate('Reset') }}
                            </button>
                            <button type="{{ getDemoModeFormButton(type: 'button') }}"
                                    class="btn btn-primary w-120 px-4 {{ getDemoModeFormButton(type: 'class') }}">
                                <i class="fi fi-sr-disk"></i>
                                {{ translate('Save') }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="card card-body mt-3">
            <form action="{{ route('admin.settings.third-party.ai-setting.assistant-capabilities-update') }}" method="post">
                @csrf
                <h3 class="mb-1">{{ translate('Shopping Assistant Support Tools') }}</h3>
                <p class="fs-12 mb-3">{{ translate('Extra jobs the customer AI assistant can do. It only uses live store data and hands over to a person when needed.') }}</p>
                @php($capabilityLabels = [
                    'order_tracking' => ['title' => translate('Order Tracking'), 'hint' => translate('Tells customers the real status of their order. Guests must give the order ID and phone number.')],
                    'product_verification' => ['title' => translate('Product Verification'), 'hint' => translate('Checks a serial number and security code with the authenticity system.')],
                    'stylist' => ['title' => translate('Virtual Stylist'), 'hint' => translate('Suggests items from other categories that complete the look. Needs Complete the Look on in Product Settings.')],
                    'store_help' => ['title' => translate('Customer Service'), 'hint' => translate('Answers from your policy pages and FAQ, and shares support ticket, WhatsApp, phone and email for human help.')],
                ])
                <div class="row g-3">
                    @foreach($capabilityLabels as $capability => $label)
                        <div class="col-md-4">
                            <div class="form-check d-flex gap-10 border rounded p-3 h-100">
                                <input class="form-check-input checkbox--input checkbox--input-lg" type="checkbox" name="{{ $capability }}" id="assistant-{{ $capability }}" value="1" {{ !empty($assistantCapabilities[$capability]) ? 'checked' : '' }}>
                                <div>
                                    <label class="form-label text-dark fw-semibold mb-1" for="assistant-{{ $capability }}">{{ $label['title'] }}</label>
                                    <p class="fs-12 mb-0">{{ $label['hint'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="{{ getDemoModeFormButton(type: 'button') }}" class="btn btn-primary {{ getDemoModeFormButton(type: 'class') }}">
                        <i class="fi fi-sr-disk"></i> {{ translate('Save Information') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div
        class="d-flex gap-2 bg-white p-2 position-fixed inset-inline-end-0 pointer shadow view-guideline-btn flex-column align-items-center"
        data-bs-toggle="offcanvas" data-bs-target="#offcanvasSetupGuide">
        <span class="bg-primary py-1 px-2 text-white rounded fs-12"><i class="fi fi-rr-redo"></i></span>
        <span class="view-guideline-btn-text text-dark fw-medium pb-2 text-nowrap">
            {{ translate('View Guideline') }}
        </span>
    </div>
    @include('ai::admin-views.ai-setting._ai-customer-limit-guideline')

@endsection
