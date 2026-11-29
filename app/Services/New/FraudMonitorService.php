<?php

namespace App\Services\New;

use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\ProductSerial;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rule-based risk signals for human review. Nothing here blocks an order or a customer.
 */
class FraudMonitorService
{
    public const SETTING_KEY = 'fraud_monitor_setup';

    public const DEFAULT_SETTINGS = [
        'high_value_amount' => 500,
        'new_account_days' => 7,
        'orders_per_day' => 3,
        'refunds_per_month' => 3,
        'failed_two_factor_per_day' => 5,
    ];

    private const LOOKBACK_DAYS = 30;

    private const ROW_LIMIT = 50;

    private const OPEN_ORDER_STATUSES = ['pending', 'confirmed', 'processing', 'out_for_delivery'];

    public function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);

        return array_merge(self::DEFAULT_SETTINGS, is_array($stored) ? $stored : []);
    }

    /** @return array<string, Collection> */
    public function getSignals(): array
    {
        $settings = $this->settings();

        return [
            'high_value_new_accounts' => $this->highValueOrdersFromNewAccounts(amount: (float) $settings['high_value_amount'], days: (int) $settings['new_account_days']),
            'rapid_orders' => $this->rapidOrders(limit: (int) $settings['orders_per_day']),
            'frequent_refunds' => $this->frequentRefunds(limit: (int) $settings['refunds_per_month']),
            'flagged_serials' => $this->flaggedSerials(),
            'failed_two_factor' => $this->failedTwoFactor(limit: (int) $settings['failed_two_factor_per_day']),
        ];
    }

    /** @return Collection<int, User> customers keyed by id, for rows that only carry a customer id */
    public function getCustomers(array $signals): Collection
    {
        $ids = collect([$signals['rapid_orders'] ?? [], $signals['frequent_refunds'] ?? []])
            ->flatten(1)
            ->pluck('customer_id')
            ->filter()
            ->unique()
            ->all();

        return $ids === [] ? collect() : User::query()->whereIn('id', $ids)->get(['id', 'f_name', 'l_name', 'phone', 'email', 'created_at'])->keyBy('id');
    }

    /** Open cash-on-delivery orders at or above the amount from accounts younger than the given days. */
    private function highValueOrdersFromNewAccounts(float $amount, int $days): Collection
    {
        return Order::query()
            ->with('customer:id,f_name,l_name,phone,email,created_at')
            ->where('payment_method', 'cash_on_delivery')
            ->whereIn('order_status', self::OPEN_ORDER_STATUSES)
            ->where('order_amount', '>=', currencyConverter(amount: $amount))
            ->where(function ($query) use ($days): void {
                $query->where('is_guest', 1)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('created_at', '>=', now()->subDays($days)));
            })
            ->latest('id')
            ->limit(self::ROW_LIMIT)
            ->get(['id', 'customer_id', 'is_guest', 'order_amount', 'order_status', 'created_at']);
    }

    /** Customers who placed more than the limit of orders within the last 24 hours. */
    private function rapidOrders(int $limit): Collection
    {
        return Order::query()
            ->select('customer_id', 'is_guest', DB::raw('COUNT(*) as orders_count'), DB::raw('SUM(order_amount) as total_amount'), DB::raw('MAX(id) as latest_order_id'))
            ->where('created_at', '>=', now()->subDay())
            ->groupBy('customer_id', 'is_guest')
            ->having('orders_count', '>', $limit)
            ->orderByDesc('orders_count')
            ->limit(self::ROW_LIMIT)
            ->get();
    }

    /** Customers with at least the limit of refund requests in the lookback window. */
    private function frequentRefunds(int $limit): Collection
    {
        return RefundRequest::query()
            ->select('customer_id', DB::raw('COUNT(*) as refunds_count'), DB::raw('SUM(amount) as total_amount'))
            ->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->groupBy('customer_id')
            ->having('refunds_count', '>=', $limit)
            ->orderByDesc('refunds_count')
            ->limit(self::ROW_LIMIT)
            ->get();
    }

    private function flaggedSerials(): Collection
    {
        return ProductSerial::query()
            ->with('product:id,name')
            ->where('is_flagged', true)
            ->latest('last_verified_at')
            ->limit(self::ROW_LIMIT)
            ->get(['id', 'product_id', 'serial_number', 'verification_count', 'last_verified_at', 'status']);
    }

    /** Staff accounts with at least the limit of wrong two-factor codes in the last 24 hours. */
    private function failedTwoFactor(int $limit): Collection
    {
        return AdminActivityLog::query()
            ->with('admin:id,name,email')
            ->select('admin_id', DB::raw('COUNT(*) as failures'), DB::raw('MAX(created_at) as last_failure'))
            ->where('action', 'auth.two-factor-failed')
            ->where('created_at', '>=', now()->subDay())
            ->groupBy('admin_id')
            ->having('failures', '>=', $limit)
            ->get();
    }
}
