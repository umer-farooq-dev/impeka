<?php

namespace App\Http\Controllers\Admin\Order;

use App\Http\Controllers\BaseController;
use App\Services\New\BusinessSettingService;
use App\Services\New\FraudMonitorService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FraudMonitorController extends BaseController
{
    public function __construct(
        private readonly FraudMonitorService $fraudMonitorService,
        private readonly BusinessSettingService $businessSettingService,
    ) {}

    public function index(?Request $request, ?string $type = null): View
    {
        $signals = $this->fraudMonitorService->getSignals();

        return view('admin-views.order.fraud-monitor', [
            'signals' => $signals,
            'customers' => $this->fraudMonitorService->getCustomers(signals: $signals),
            'settings' => $this->fraudMonitorService->settings(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'high_value_amount' => 'required|numeric|min:0',
            'new_account_days' => 'required|integer|min:1|max:365',
            'orders_per_day' => 'required|integer|min:1|max:100',
            'refunds_per_month' => 'required|integer|min:1|max:100',
            'failed_two_factor_per_day' => 'required|integer|min:1|max:100',
        ]);

        $this->businessSettingService->updateOrInsert(params: ['type' => FraudMonitorService::SETTING_KEY], data: ['value' => json_encode([
            'high_value_amount' => (float) $request['high_value_amount'],
            'new_account_days' => (int) $request['new_account_days'],
            'orders_per_day' => (int) $request['orders_per_day'],
            'refunds_per_month' => (int) $request['refunds_per_month'],
            'failed_two_factor_per_day' => (int) $request['failed_two_factor_per_day'],
        ])]);

        ToastMagic::success(translate('Updated successfully'));

        return back();
    }
}
