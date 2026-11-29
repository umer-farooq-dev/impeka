<?php

namespace App\Services\New;

use App\Models\Cart;
use App\Models\OrderDetail;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Limited edition drops: a launch time (with early access for VIP tiers) and a per-customer purchase limit.
 */
class LimitedEditionService
{
    public const SETTING_KEY = 'limited_edition_status';

    public const REASON_NOT_LAUNCHED = 'limited-not-launched';

    public const REASON_PURCHASE_LIMIT = 'limited-purchase-limit';

    private const EXCLUDED_ORDER_STATUSES = ['canceled', 'failed', 'returned'];

    public function __construct(private readonly VipMembershipService $vipMembershipService) {}

    public function isEnabled(): bool
    {
        return (bool) getWebConfig(name: self::SETTING_KEY);
    }

    public function isLimited(Model $product): bool
    {
        return $this->isEnabled() && (bool) $product->getRawOriginal('is_limited_edition');
    }

    public function launchAt(Model $product): ?CarbonInterface
    {
        $value = $product->getRawOriginal('launch_at');

        return $value ? Carbon::parse($value) : null;
    }

    public function hasEarlyAccess(Model $product, ?int $customerId): bool
    {
        $tierKey = $product->getRawOriginal('early_access_tier');

        if (blank($tierKey) || $customerId === null) {
            return false;
        }

        $membership = $this->vipMembershipService->getMembership(customerId: $customerId);

        return $membership !== null
            && $this->vipMembershipService->getTierRank($membership['tier']['key'] ?? null) >= $this->vipMembershipService->getTierRank($tierKey);
    }

    public function isPurchasableNow(Model $product, ?int $customerId): bool
    {
        if (! $this->isLimited($product)) {
            return true;
        }

        $launchAt = $this->launchAt($product);

        return $launchAt === null || $launchAt->isPast() || $this->hasEarlyAccess(product: $product, customerId: $customerId);
    }

    /** Units the customer may still add, or null when there is no limit. */
    public function remainingAllowance(Model $product, ?int $customerId, int|string|null $guestId, ?int $ignoreCartItemId = null): ?int
    {
        $limit = (int) $product->getRawOriginal('purchase_limit');

        if (! $this->isLimited($product) || $limit <= 0) {
            return null;
        }

        $inCart = Cart::query()
            ->where('product_id', $product->id)
            ->when($customerId !== null, fn ($query) => $query->where('customer_id', $customerId)->where('is_guest', 0))
            ->when($customerId === null, fn ($query) => $query->where('customer_id', $guestId)->where('is_guest', 1))
            ->when($ignoreCartItemId !== null, fn ($query) => $query->where('id', '!=', $ignoreCartItemId))
            ->sum('quantity');

        $ordered = $customerId === null ? 0 : OrderDetail::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($order) => $order->where('customer_id', $customerId)->where('is_guest', 0)->whereNotIn('order_status', self::EXCLUDED_ORDER_STATUSES))
            ->sum('qty');

        return max(0, $limit - (int) $inCart - (int) $ordered);
    }

    /** @return array{status: int, reason: string, launch_at?: string, purchase_limit?: int, remaining?: int}|null */
    public function getCartBlocker(Model $product, int $quantity, ?int $customerId, int|string|null $guestId, ?int $ignoreCartItemId = null): ?array
    {
        if (! $this->isLimited($product)) {
            return null;
        }

        if (! $this->isPurchasableNow(product: $product, customerId: $customerId)) {
            return ['status' => 0, 'reason' => self::REASON_NOT_LAUNCHED, 'launch_at' => $this->launchAt($product)?->format('d M Y, h:i A')];
        }

        $remaining = $this->remainingAllowance(product: $product, customerId: $customerId, guestId: $guestId, ignoreCartItemId: $ignoreCartItemId);

        if ($remaining !== null && $quantity > $remaining) {
            return ['status' => 0, 'reason' => self::REASON_PURCHASE_LIMIT, 'purchase_limit' => (int) $product->getRawOriginal('purchase_limit'), 'remaining' => $remaining];
        }

        return null;
    }

    public function earlyAccessTierName(Model $product): ?string
    {
        $tierKey = $product->getRawOriginal('early_access_tier');

        return collect($this->vipMembershipService->settings()['tiers'])->firstWhere('key', $tierKey)['name'] ?? null;
    }
}
