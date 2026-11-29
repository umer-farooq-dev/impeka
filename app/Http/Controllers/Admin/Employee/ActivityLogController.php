<?php

namespace App\Http\Controllers\Admin\Employee;

use App\Http\Controllers\BaseController;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Services\New\AdminActivityLogService;
use App\Services\New\BusinessSettingService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActivityLogController extends BaseController
{
    public function __construct(
        private readonly AdminActivityLogService $adminActivityLogService,
        private readonly BusinessSettingService $businessSettingService,
    ) {}

    public function index(?Request $request, ?string $type = null): View
    {
        $filters = [
            'admin_id' => $request['admin_id'] ? (int) $request['admin_id'] : null,
            'search' => $request['search'],
            'from' => $request['from'],
            'to' => $request['to'],
        ];

        return view('admin-views.employee.activity-log', [
            'logs' => $this->adminActivityLogService->getList(filters: $filters, dataLimit: getWebConfig(name: 'pagination_limit')),
            'filters' => $filters,
            'staff' => Admin::query()->orderBy('name')->pluck('name', 'id')->all(),
            'settings' => AdminActivityLog::settings(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $request->validate(['retention_days' => 'required|integer|min:7|max:3650']);

        $this->businessSettingService->updateOrInsert(params: ['type' => AdminActivityLog::SETTING_KEY], data: ['value' => json_encode([
            'status' => $request->boolean('status') ? 1 : 0,
            'retention_days' => (int) $request['retention_days'],
        ])]);

        ToastMagic::success(translate('Updated successfully'));

        return back();
    }
}
