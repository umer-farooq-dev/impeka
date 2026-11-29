<?php

namespace App\Http\Controllers\Admin\Customer;

use App\Http\Controllers\BaseController;
use App\Services\New\BusinessSettingService;
use App\Services\New\VipMembershipService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VipMembershipController extends BaseController
{
    private const MAX_TIERS = 6;

    public function __construct(
        private readonly VipMembershipService $vipMembershipService,
        private readonly BusinessSettingService $businessSettingService,
    ) {}

    public function index(?Request $request, ?string $type = null): View
    {
        $settings = $this->vipMembershipService->settings();

        return view('admin-views.customer.vip-membership', [
            'settings' => $settings,
            'tierRows' => array_pad($settings['tiers'], self::MAX_TIERS, ['key' => '', 'name' => '', 'min_spend' => '', 'benefits' => '']),
            'birthday' => $this->vipMembershipService->birthdaySettings(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'period_months' => 'required|integer|min:1|max:60',
            'tiers' => 'array|max:'.self::MAX_TIERS,
            'tiers.*.name' => 'nullable|string|max:50',
            'tiers.*.min_spend' => 'nullable|numeric|min:0',
            'tiers.*.benefits' => 'nullable|string|max:500',
        ]);

        $tiers = collect($request->input('tiers', []))
            ->filter(fn (array $tier): bool => filled($tier['name'] ?? null))
            ->map(fn (array $tier): array => [
                'key' => filled($tier['key'] ?? null) ? $tier['key'] : Str::slug($tier['name']),
                'name' => $tier['name'],
                'min_spend' => (float) ($tier['min_spend'] ?? 0),
                'benefits' => (string) ($tier['benefits'] ?? ''),
            ])
            ->sortBy('min_spend')
            ->values()
            ->all();

        $this->businessSettingService->updateOrInsert(params: ['type' => VipMembershipService::SETTING_KEY], data: ['value' => json_encode([
            'status' => $request->boolean('status') ? 1 : 0,
            'period_months' => (int) $request['period_months'],
            'tiers' => $tiers,
        ])]);

        ToastMagic::success(translate('Updated successfully'));

        return back();
    }

    public function updateBirthday(Request $request): RedirectResponse
    {
        $request->validate([
            'discount_type' => ['required', Rule::in(['percentage', 'amount'])],
            'discount' => 'required|numeric|gt:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'valid_days' => 'required|integer|min:1|max:90',
            'vendor' => ['required', Rule::in(['inhouse', 'all'])],
        ]);

        $this->businessSettingService->updateOrInsert(params: ['type' => VipMembershipService::BIRTHDAY_SETTING_KEY], data: ['value' => json_encode([
            'status' => $request->boolean('status') ? 1 : 0,
            'discount_type' => $request['discount_type'],
            'discount' => (float) $request['discount'],
            'max_discount' => (float) ($request['max_discount'] ?? 0),
            'min_purchase' => (float) ($request['min_purchase'] ?? 0),
            'valid_days' => (int) $request['valid_days'],
            'vendor' => $request['vendor'],
        ])]);

        ToastMagic::success(translate('Updated successfully'));

        return back();
    }
}
