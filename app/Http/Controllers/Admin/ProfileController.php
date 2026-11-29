<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\Profile\PasswordUpdateRequest;
use App\Http\Requests\Admin\Profile\UpdateRequest;
use App\Services\New\AdminService;
use App\Services\New\Auth\AdminTwoFactorService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ProfileController extends BaseController
{
    public function __construct(
        private readonly AdminService $adminService,
        private readonly AdminTwoFactorService $adminTwoFactorService,
    ) {}

    public function index(?Request $request, ?string $type = null): View|Collection|LengthAwarePaginator|null|callable|RedirectResponse {}

    public function getUpdateView(string|int $id): View|RedirectResponse
    {
        $this->abortUnlessOwnProfile(id: $id);

        $admin = $this->adminService->find(id: $id);
        $shopBanner = getWebConfig('shop_banner');

        $twoFactorAvailable = $this->adminTwoFactorService->isAvailable();
        $twoFactorEnabled = $this->adminTwoFactorService->isEnabledFor(admin: $admin);
        $twoFactorSetup = null;

        if ($twoFactorAvailable && ! $twoFactorEnabled) {
            $secret = session(AdminTwoFactorService::SETUP_SECRET_SESSION_KEY) ?: $this->adminTwoFactorService->generateSecret();
            session()->put(AdminTwoFactorService::SETUP_SECRET_SESSION_KEY, $secret);
            $twoFactorSetup = ['secret' => $secret, 'uri' => $this->adminTwoFactorService->getOtpAuthUri(secret: $secret, accountName: (string) $admin->email)];
        }

        return view('admin-views.profile.update-view', compact('admin', 'shopBanner', 'twoFactorAvailable', 'twoFactorEnabled', 'twoFactorSetup'));
    }

    public function update(UpdateRequest $request, string|int $id): RedirectResponse
    {
        $this->abortUnlessOwnProfile(id: $id);

        $this->adminService->update(
            id: auth('admin')->id(),
            data: [
                'name' => $request['name'],
                'email' => $request['email'],
                'phone' => $request['phone'],
            ],
            image: $request->file('image'),
        );
        ToastMagic::success(translate(':item updated successfully', ['item' => translate('Profile')]));

        return redirect()->back();
    }

    public function updatePassword(PasswordUpdateRequest $request, string|int $id): RedirectResponse
    {
        $this->abortUnlessOwnProfile(id: $id);

        $this->adminService->update(id: auth('admin')->id(), data: ['password' => bcrypt($request['password'])]);
        ToastMagic::success(translate('Password updated successfully'));

        return redirect()->back();
    }

    public function enableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);
        $admin = auth('admin')->user();
        $secret = (string) session(AdminTwoFactorService::SETUP_SECRET_SESSION_KEY);

        if (! $this->adminTwoFactorService->isAvailable() || $secret === '' || ! $this->adminTwoFactorService->verify(secret: $secret, code: $request['code'])) {
            ToastMagic::error(translate('The code is not correct. Please try again.'));

            return back();
        }

        $this->adminTwoFactorService->enable(admin: $admin, secret: $secret);
        session()->forget(AdminTwoFactorService::SETUP_SECRET_SESSION_KEY);
        ToastMagic::success(translate('Two-factor authentication is on'));

        return back();
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);
        $admin = auth('admin')->user();

        if (! $this->adminTwoFactorService->isEnabledFor(admin: $admin) || ! $this->adminTwoFactorService->verify(secret: (string) $admin->two_factor_secret, code: $request['code'])) {
            ToastMagic::error(translate('The code is not correct. Please try again.'));

            return back();
        }

        $this->adminTwoFactorService->disable(admin: $admin);
        ToastMagic::success(translate('Two-factor authentication is off'));

        return back();
    }

    private function abortUnlessOwnProfile(string|int $id): void
    {
        abort_unless((int) $id === (int) auth('admin')->id(), 403);
    }
}
