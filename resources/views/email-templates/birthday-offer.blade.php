<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>{{ translate('Happy birthday') }}</title>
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
            {{ translate('Happy birthday') }}, {{ $customerName ?: translate('dear customer') }}!
        </div>
        <div class="card-body text-center">
            <p>{{ translate('A small gift from us. Use this code at checkout') }}:</p>
            <h2>{{ $couponCode }}</h2>
            <p>{{ translate('Valid until') }} {{ $expiresOn }}</p>
            <a class="btn btn--primary d-block text-center width-100" href="{{ $shopUrl }}">{{ translate('Shop now') }}</a>
        </div>
    </div>
</div>
</body>
</html>
