<?php

namespace App\Services\New;

use App\Models\ExchangeRequest;
use App\Models\OrderDetail;
use App\Services\BaseService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ExchangeRequestService extends BaseService
{
    public const SETTING_KEY = 'product_exchange_setup';

    public const DEFAULT_SETTINGS = ['status' => 1, 'day_limit' => 7];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_COMPLETED];

    public const OPEN_STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED];

    /** @var array<string, array<int, string>> allowed next statuses */
    public const TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_APPROVED, self::STATUS_REJECTED],
        self::STATUS_APPROVED => [self::STATUS_COMPLETED, self::STATUS_REJECTED],
        self::STATUS_REJECTED => [],
        self::STATUS_COMPLETED => [],
    ];

    public const BLOCKER_DISABLED = 'disabled';

    public const BLOCKER_NOT_DELIVERED = 'not_delivered';

    public const BLOCKER_WINDOW_EXPIRED = 'window_expired';

    public const BLOCKER_ALREADY_REQUESTED = 'already_requested';

    public const BLOCKER_REFUND_REQUESTED = 'refund_requested';

    private const DELIVERED = 'delivered';

    public function __construct(ExchangeRequest $exchangeRequest)
    {
        parent::__construct($exchangeRequest);
    }

    public function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);

        return array_merge(self::DEFAULT_SETTINGS, is_array($stored) ? $stored : []);
    }

    public function getBlocker(Model $orderDetail, string $orderStatus): ?string
    {
        $settings = $this->settings();

        return match (true) {
            ! $settings['status'] => self::BLOCKER_DISABLED,
            (int) $orderDetail->refund_request !== 0 => self::BLOCKER_REFUND_REQUESTED,
            $orderStatus !== self::DELIVERED || $orderDetail->delivery_status !== self::DELIVERED => self::BLOCKER_NOT_DELIVERED,
            $this->isWindowExpired(orderDetail: $orderDetail, dayLimit: (int) $settings['day_limit']) => self::BLOCKER_WINDOW_EXPIRED,
            $this->query()->where('order_details_id', $orderDetail->id)->whereIn('status', [...self::OPEN_STATUSES, self::STATUS_COMPLETED])->exists() => self::BLOCKER_ALREADY_REQUESTED,
            default => null,
        };
    }

    public function blockerMessage(string $blocker): string
    {
        return [
            self::BLOCKER_DISABLED => translate('Exchanges are not available right now'),
            self::BLOCKER_NOT_DELIVERED => translate('You can request an exchange after the order is delivered'),
            self::BLOCKER_WINDOW_EXPIRED => translate('The exchange period for this item has ended'),
            self::BLOCKER_ALREADY_REQUESTED => translate('An exchange has already been requested for this item'),
            self::BLOCKER_REFUND_REQUESTED => translate('A refund has already been requested for this item'),
        ][$blocker] ?? translate('Exchange is not available for this item');
    }

    /** @return array<int, ExchangeRequest> keyed by order detail id */
    public function getLatestByOrderDetails(array $orderDetailIds): array
    {
        return $this->query()
            ->whereIn('order_details_id', $orderDetailIds)
            ->orderBy('id')
            ->get()
            ->keyBy('order_details_id')
            ->all();
    }

    public function create(OrderDetail $orderDetail, int $customerId, string $reason, ?string $preferredOption): Model
    {
        $order = $orderDetail->order;

        return $this->query()->create([
            'order_id' => $orderDetail->order_id,
            'order_details_id' => $orderDetail->id,
            'customer_id' => $customerId,
            'product_id' => $orderDetail->product_id,
            'seller_id' => $order?->seller_id,
            'seller_is' => $order?->seller_is ?? 'admin',
            'reason' => $reason,
            'preferred_option' => $preferredOption,
            'status' => self::STATUS_PENDING,
            'changed_by' => 'customer',
        ]);
    }

    public function getList(
        ?string $searchValue = null,
        int|string $dataLimit = DEFAULT_DATA_LIMIT,
        ?int $page = null,
        array $filters = [],
    ): Collection|LengthAwarePaginator {
        $query = $this->query()
            ->with(['customer:id,f_name,l_name,phone', 'product:id,name,thumbnail,thumbnail_storage_type'])
            ->when($searchValue, fn (Builder $builder) => $builder->where(function (Builder $inner) use ($searchValue): void {
                $inner->where('order_id', 'like', '%'.$this->escapeLikeWildcards($searchValue).'%')
                    ->orWhere('id', $searchValue);
            }))
            ->when(! empty($filters['status']), fn (Builder $builder) => $builder->where('status', $filters['status']))
            ->when(! empty($filters['seller_is']), fn (Builder $builder) => $builder->where('seller_is', $filters['seller_is']))
            ->when(array_key_exists('seller_id', $filters), fn (Builder $builder) => $builder->where('seller_id', $filters['seller_id']))
            ->when(! empty($filters['customer_id']), fn (Builder $builder) => $builder->where('customer_id', $filters['customer_id']))
            ->orderByDesc('id');

        return $dataLimit === 'all'
            ? $query->get()
            : $query->paginate(perPage: (int) $dataLimit, page: $page)
                ->appends(array_filter(['searchValue' => $searchValue, 'status' => $filters['status'] ?? null]));
    }

    public function getStatusCounts(array $filters = []): array
    {
        $counts = $this->query()
            ->when(! empty($filters['seller_is']), fn (Builder $builder) => $builder->where('seller_is', $filters['seller_is']))
            ->when(array_key_exists('seller_id', $filters), fn (Builder $builder) => $builder->where('seller_id', $filters['seller_id']))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return array_map('intval', array_merge(array_fill_keys(self::STATUSES, 0), $counts));
    }

    public function updateStatus(mixed $id, string $status, ?string $note, string $changedBy, array $scope = []): ?Model
    {
        $exchange = $this->query()->where($scope)->find($id);

        if ($exchange === null || ! in_array($status, self::TRANSITIONS[$exchange->status] ?? [], true)) {
            return null;
        }

        $exchange->fill(['status' => $status, 'note' => $note ?? $exchange->note, 'changed_by' => $changedBy])->save();

        return $exchange;
    }

    private function isWindowExpired(Model $orderDetail, int $dayLimit): bool
    {
        $deliveredAt = $orderDetail->refund_started_at ?? $orderDetail->updated_at;

        return $deliveredAt instanceof CarbonInterface && $deliveredAt->diffInDays(now()) > $dayLimit;
    }
}
