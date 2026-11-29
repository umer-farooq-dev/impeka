<?php

namespace App\Services\New;

use App\Mail\BirthdayOfferMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * VIP tiers are earned from delivered order value over a rolling period; birthday offers
 * are single-use coupons created through the store's normal coupon system.
 */
class VipMembershipService
{
    public const SETTING_KEY = 'vip_membership_setup';

    public const BIRTHDAY_SETTING_KEY = 'birthday_offer_setup';

    public const DEFAULT_SETTINGS = [
        'status' => 1,
        'period_months' => 12,
        'tiers' => [
            ['key' => 'classic', 'name' => 'Classic', 'min_spend' => 0, 'benefits' => 'Member news and new collection updates'],
            ['key' => 'gold', 'name' => 'Gold', 'min_spend' => 1000, 'benefits' => 'Early access to new collections and a birthday gift'],
            ['key' => 'prive', 'name' => 'Privé', 'min_spend' => 5000, 'benefits' => 'First access to limited editions, priority support and a birthday gift'],
        ],
    ];

    public const DEFAULT_BIRTHDAY_SETTINGS = [
        'status' => 0,
        'discount_type' => 'percentage',
        'discount' => 10,
        'max_discount' => 50,
        'min_purchase' => 0,
        'valid_days' => 14,
        'vendor' => 'inhouse',
    ];

    private const DELIVERED = 'delivered';

    public function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);
        $settings = array_merge(self::DEFAULT_SETTINGS, is_array($stored) ? $stored : []);
        $settings['tiers'] = collect($settings['tiers'] ?? [])->sortBy('min_spend')->values()->all();

        return $settings;
    }

    public function birthdaySettings(): array
    {
        $stored = getWebConfig(name: self::BIRTHDAY_SETTING_KEY);

        return array_merge(self::DEFAULT_BIRTHDAY_SETTINGS, is_array($stored) ? $stored : []);
    }

    /** Delivered order value in USD base currency over the qualifying period. */
    public function getSpend(int $customerId): float
    {
        return (float) Order::query()
            ->where('customer_id', $customerId)
            ->where('is_guest', 0)
            ->where('order_status', self::DELIVERED)
            ->where('created_at', '>=', now()->subMonths(max(1, (int) $this->settings()['period_months'])))
            ->sum('order_amount');
    }

    /**
     * @return array{tier: ?array, next: ?array, spend: float, remaining: float, period_months: int}|null
     */
    public function getMembership(int $customerId): ?array
    {
        $settings = $this->settings();

        if (! $settings['status'] || $settings['tiers'] === []) {
            return null;
        }

        $spend = $this->getSpend(customerId: $customerId);
        $current = null;
        $next = null;

        foreach ($settings['tiers'] as $tier) {
            if ($spend >= currencyConverter(amount: (float) $tier['min_spend'])) {
                $current = $tier;
            } elseif ($next === null) {
                $next = $tier;
            }
        }

        return [
            'tier' => $current,
            'next' => $next,
            'spend' => $spend,
            'remaining' => $next ? max(0, currencyConverter(amount: (float) $next['min_spend']) - $spend) : 0,
            'period_months' => (int) $settings['period_months'],
        ];
    }

    /** Rank of a tier key in the configured order, used for early access; -1 if unknown. */
    public function getTierRank(?string $tierKey): int
    {
        $keys = array_column($this->settings()['tiers'], 'key');
        $rank = $tierKey !== null ? array_search($tierKey, $keys, true) : false;

        return $rank === false ? -1 : (int) $rank;
    }

    /** @return array{sent: int, failed: int} */
    public function sendBirthdayOffers(): array
    {
        $settings = $this->birthdaySettings();

        if (! $settings['status']) {
            return ['sent' => 0, 'failed' => 0];
        }

        $today = now();
        $sent = 0;
        $failed = 0;

        $customers = User::query()
            ->where('is_active', 1)
            ->whereNotNull('date_of_birth')
            ->whereMonth('date_of_birth', $today->month)
            ->whereDay('date_of_birth', $today->day)
            ->where(fn ($query) => $query->whereNull('birthday_offer_year')->orWhere('birthday_offer_year', '<', $today->year))
            ->get(['id', 'f_name', 'l_name', 'email', 'date_of_birth']);

        foreach ($customers as $customer) {
            try {
                $coupon = DB::transaction(function () use ($customer, $settings, $today) {
                    $coupon = app(CouponService::class)->create(data: [
                        'coupon_type' => CouponService::TYPE_DISCOUNT_ON_PURCHASE,
                        'title' => translate('Happy birthday'),
                        'code' => 'BDAY'.strtoupper(Str::random(8)),
                        'start_date' => $today->toDateString(),
                        'expire_date' => $today->copy()->addDays(max(1, (int) $settings['valid_days']))->toDateString(),
                        'min_purchase' => (float) $settings['min_purchase'],
                        'coupon_bearer' => CouponService::BEARER_INHOUSE,
                        'seller_id' => $settings['vendor'] === 'all' ? CouponService::VENDOR_ALL : CouponService::VENDOR_INHOUSE,
                        'customer_id' => $customer->id,
                        'limit' => 1,
                        'discount_type' => $settings['discount_type'],
                        'discount' => (float) $settings['discount'],
                        'max_discount' => (float) $settings['max_discount'],
                    ]);
                    $customer->forceFill(['birthday_offer_year' => $today->year])->save();

                    return $coupon;
                });

                if (filled($customer->email)) {
                    Mail::to($customer->email)->send(new BirthdayOfferMail(
                        customerName: trim($customer->f_name.' '.$customer->l_name),
                        couponCode: (string) $coupon->code,
                        expiresOn: (string) $coupon->expire_date,
                    ));
                }

                $sent++;
            } catch (Throwable $exception) {
                $failed++;
                Log::warning('Birthday offer failed', ['customer_id' => $customer->id, 'error' => $exception->getMessage()]);
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }
}
