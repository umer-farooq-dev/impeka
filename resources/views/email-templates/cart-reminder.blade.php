<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>{{ translate('Your cart') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/back-end/css/email-basic.css') }}">
</head>
<body>
@php($companyName = getWebConfig(name: 'company_name'))
@php($companyLogo = getWebConfig(name: 'company_web_logo'))
<div class="d-flex justify-content-center align-items-center m-auto vh-100">
    <div class="card">
        <div class="m-auto bg-white pt-40px pb-40px text-center">
            <div class="d-flex justify-content-center align-items-center gap-1">
                <img src="{{ getStorageImages(path: $companyLogo, type: 'backend-logo') }}" alt="{{ $companyName }}" class="width-auto h-50px">
                {{ $companyName }}
            </div>
        </div>
        <div class="card-header mb-3 text-center">
            {{ translate('Hi') }} {{ $customerName ?: translate('there') }},
        </div>
        <div class="card-body">
            <p>{{ $reminderMessage }}</p>
            <p>{{ translate('Items in your cart') }}: {{ $itemCount }}</p>
            <a class="btn btn--primary d-block text-center width-100" href="{{ $cartUrl }}">
                {{ translate('Go to my cart') }}
            </a>
            <p class="mt-3">{{ translate('You receive this because you subscribed to our newsletter. Unsubscribe any time from your account.') }}</p>
        </div>
    </div>
</div>
</body>
</html>
