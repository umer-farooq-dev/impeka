<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\New\AdminActivityLogService;
use App\Services\New\Auth\AdminAuthService;
use App\Services\New\Auth\AdminTwoFactorService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly AdminTwoFactorService $adminTwoFactorService,
        private readonly AdminAuthService $adminAuthService,
    ) {
        $this->middleware('guest:admin');
    }

    public function index(): View|RedirectResponse
    {
        if ($this->pendingAdmin() === null) {
            return $this->restartLogin();
        }

        return view('admin-views.auth.two-factor');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);

        $pending = session(AdminTwoFactorService::PENDING_LOGIN_SESSION_KEY);
        $admin = $this->pendingAdmin();

        if ($admin === null) {
            return $this->restartLogin();
        }

        if (! $this->adminTwoFactorService->verify(secret: (string) $admin->two_factor_secret, code: $request['code'])) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
            app(AdminActivityLogService::class)->record(adminId: (int) $admin->id, action: AdminActivityLogService::ACTION_TWO_FACTOR_FAILED, request: $request, statusCode: 422);

            if ($pending['attempts'] >= AdminTwoFactorService::MAX_CODE_ATTEMPTS) {
                return $this->restartLogin(message: translate('Too many wrong codes. Please sign in again.'));
            }

            session()->put(AdminTwoFactorService::PENDING_LOGIN_SESSION_KEY, $pending);
            ToastMagic::error(translate('The code is not correct. Please try again.'));

            return back();
        }

        session()->forget(AdminTwoFactorService::PENDING_LOGIN_SESSION_KEY);
        session()->regenerate();
        auth('admin')->login($admin, (bool) ($pending['remember'] ?? false));
        $this->adminAuthService->clearLoginFailures(identity: (string) ($pending['identity'] ?? $admin->email), account: null);
        app(AdminActivityLogService::class)->record(adminId: (int) $admin->id, action: AdminActivityLogService::ACTION_LOGIN, request: $request, statusCode: 200, subject: ['two_factor' => 'yes']);

        return redirect(businessModuleDashboardUrl());
    }

    private function pendingAdmin(): ?Admin
    {
        $pending = session(AdminTwoFactorService::PENDING_LOGIN_SESSION_KEY);

        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->timestamp) {
            return null;
        }

        $admin = Admin::query()->find($pending['admin_id'] ?? null);

        return $this->adminTwoFactorService->requiresCode(admin: $admin) ? $admin : null;
    }

    private function restartLogin(?string $message = null): RedirectResponse
    {
        $pending = session(AdminTwoFactorService::PENDING_LOGIN_SESSION_KEY);
        $admin = is_array($pending) ? Admin::query()->find($pending['admin_id'] ?? null) : null;
        session()->forget(AdminTwoFactorService::PENDING_LOGIN_SESSION_KEY);

        if ($message !== null) {
            ToastMagic::error($message);
        }

        $loginUrlKey = $admin !== null && $this->adminAuthService->loginRoleFor(account: $admin) === UserRole::EMPLOYEE
            ? 'employee_login_url'
            : 'admin_login_url';

        return redirect('login/'.getWebConfig(name: $loginUrlKey));
    }
}
