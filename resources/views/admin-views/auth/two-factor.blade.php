<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="_token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="robots" content="nofollow, noindex ">
    <title>{{ translate('Two-factor authentication') }}</title>
    <link rel="shortcut icon" href="{{ getStorageImages(path: getWebConfig(name: 'company_fav_icon'), type: 'backend-logo') }}">
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/backend/libs/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/backend/admin/css/style.css') }}">
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/backend/admin/css/style-extended.css') }}">
    <link rel="stylesheet" href="{{ dynamicAsset(path: 'public/assets/backend/admin/css/custom.css') }}">
    @if ($web_config['primary_color'])
        <style>
            :root {
                --bs-primary: {!! $web_config['primary_color'] !!};
            }
        </style>
    @endif
    {!! ToastMagic::styles() !!}
</head>
<body>
    <main id="content" role="main" class="main">
        <div class="auth-wrapper">
            <div class="auth-wrapper-left"
                 style="background: url('{{ dynamicAsset('public/assets/back-end/img/login-bg.webp') }}') no-repeat center center / cover">
                <div class="auth-left-cont user-select-none">
                    <a class="d-inline-flex mb-5" href="{{ route('home') }}">
                        <img width="310" src="{{ getStorageImages(path: getWebConfig(name: 'company_web_logo'), type: 'backend-logo') }}" alt="Logo">
                    </a>
                </div>
            </div>
            <div class="auth-wrapper-right">
                <div class="auth-wrapper-form">
                    <form action="{{ route('admin.auth.two-factor') }}" method="post">
                        @csrf
                        <div class="user-select-none">
                            <h1 class="auth-title">{{ translate('Two-factor authentication') }}</h1>
                            <p class="auth-subtitle">{{ translate('Open your authenticator app and enter the 6-digit code') }}</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="two-factor-code">{{ translate('Code') }}</label>
                            <input type="text" class="form-control form-control-lg" name="code" id="two-factor-code"
                                   inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-lg btn-block btn-primary w-100 mt-2">{{ translate('Verify') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
    {!! ToastMagic::scripts() !!}
</body>
</html>
