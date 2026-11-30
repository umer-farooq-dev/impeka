<?php

namespace App\Services\New;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ProductSerialScan;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductSerialService extends BaseService
{
    public const SETTING_KEY = 'product_authenticity_setup';

    public const DEFAULT_SETTINGS = [
        'status' => 1,
        'serial_prefix' => 'IMP',
        'require_security_code' => 1,
        'suspicious_scan_limit' => 5,
        'auto_assign_on_order' => 1,
        'owner_display' => self::OWNER_DISPLAY_MASKED,
    ];

    public const OWNER_DISPLAY_HIDDEN = 'hidden';

    public const OWNER_DISPLAY_MASKED = 'masked';

    public const OWNER_DISPLAY_FULL = 'full';

    public const OWNER_DISPLAYS = [self::OWNER_DISPLAY_HIDDEN, self::OWNER_DISPLAY_MASKED, self::OWNER_DISPLAY_FULL];

    /** Order statuses that hand the serial back to the product, because the bag came back or never left. */
    public const RELEASE_ORDER_STATUSES = ['canceled', 'failed', 'returned'];

    public const AVAILABILITY_UNASSIGNED = 'unassigned';

    public const AVAILABILITY_IN_STOCK = 'in_stock';

    public const AVAILABILITY_SOLD = 'sold';

    public const AVAILABILITIES = [self::AVAILABILITY_UNASSIGNED, self::AVAILABILITY_IN_STOCK, self::AVAILABILITY_SOLD];

    public const MAX_ATTACH_PER_REQUEST = 500;

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REVOKED = 'revoked';

    public const STATUSES = [self::STATUS_INACTIVE, self::STATUS_ACTIVE, self::STATUS_REVOKED];

    public const RESULT_AUTHENTIC = 'authentic';

    public const RESULT_NOT_FOUND = 'not_found';

    public const RESULT_INVALID_CODE = 'invalid_code';

    public const RESULT_INACTIVE = 'inactive';

    public const RESULT_REVOKED = 'revoked';

    public const MAX_GENERATE_QUANTITY = 500;

    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const SERIAL_RANDOM_LENGTH = 8;

    private const SECURITY_CODE_LENGTH = 6;

    private const TOKEN_LENGTH = 40;

    public function __construct(ProductSerial $productSerial, private readonly ProductSerialScan $scan)
    {
        parent::__construct($productSerial);
    }

    public function settings(): array
    {
        $stored = getWebConfig(name: self::SETTING_KEY);

        return array_merge(self::DEFAULT_SETTINGS, is_array($stored) ? $stored : []);
    }

    public function isEnabled(): bool
    {
        return (bool) $this->settings()['status'];
    }

    public function getList(
        ?string $searchValue = null,
        int|string $dataLimit = DEFAULT_DATA_LIMIT,
        ?int $page = null,
        array $filters = [],
    ): Collection|LengthAwarePaginator {
        $query = $this->query()
            ->with(['product:id,name,thumbnail,thumbnail_storage_type,added_by,user_id', 'order:id,customer_id,is_guest,shipping_address_data,billing_address_data', 'order.customer:id,f_name,l_name'])
            ->when($searchValue, fn (Builder $builder) => $builder->where(function (Builder $inner) use ($searchValue): void {
                $like = '%'.$this->escapeLikeWildcards($searchValue).'%';
                $inner->where('serial_number', 'like', $like)->orWhere('batch', 'like', $like);
            }))
            ->when(! empty($filters['status']), fn (Builder $builder) => $builder->where('status', $filters['status']))
            ->when(! empty($filters['product_id']), fn (Builder $builder) => $builder->where('product_id', $filters['product_id']))
            ->when(! empty($filters['batch']), fn (Builder $builder) => $builder->where('batch', $filters['batch']))
            ->when(! empty($filters['flagged']), fn (Builder $builder) => $builder->where('is_flagged', true))
            ->when(($filters['availability'] ?? null) === self::AVAILABILITY_UNASSIGNED, fn (Builder $builder) => $builder->whereNull('product_id'))
            ->when(($filters['availability'] ?? null) === self::AVAILABILITY_IN_STOCK, fn (Builder $builder) => $builder->whereNotNull('product_id')->whereNull('order_id'))
            ->when(($filters['availability'] ?? null) === self::AVAILABILITY_SOLD, fn (Builder $builder) => $builder->whereNotNull('order_id'))
            ->when(array_key_exists('shop_id', $filters), fn (Builder $builder) => $builder->where('shop_id', $filters['shop_id']))
            ->orderByDesc('id');

        return $dataLimit === 'all'
            ? $query->get()
            : $query->paginate(perPage: (int) $dataLimit, page: $page)
                ->appends(array_filter(['searchValue' => $searchValue, ...$filters], fn ($value) => $value !== null && $value !== ''));
    }

    public function find(mixed $id, array $relations = [], ?int $shopId = null): ?Model
    {
        return $this->query()
            ->with($relations)
            ->when($shopId !== null, fn (Builder $builder) => $builder->where('shop_id', $shopId))
            ->find($id);
    }

    public function getStats(?int $shopId = null): array
    {
        $row = $this->query()
            ->when($shopId !== null, fn (Builder $builder) => $builder->where('shop_id', $shopId))
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(status = 'active') as active")
            ->selectRaw("SUM(status = 'inactive') as inactive")
            ->selectRaw("SUM(status = 'revoked') as revoked")
            ->selectRaw('SUM(is_flagged = 1) as flagged')
            ->selectRaw('SUM(product_id IS NULL) as unassigned')
            ->selectRaw('SUM(product_id IS NOT NULL AND order_id IS NULL) as in_stock')
            ->selectRaw('SUM(order_id IS NOT NULL) as sold')
            ->first();

        return array_map('intval', $row?->only(['total', 'active', 'inactive', 'revoked', 'flagged', 'unassigned', 'in_stock', 'sold']) ?? []);
    }

    /** @return array<int, string> product id => name */
    public function getProductOptions(?int $shopId = null): array
    {
        return Product::query()
            ->withoutGlobalScopes()
            ->where('product_type', 'physical')
            ->when($shopId !== null, fn (Builder $builder) => $builder->where('shop_id', $shopId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function getBatches(?int $shopId = null): array
    {
        return $this->query()
            ->when($shopId !== null, fn (Builder $builder) => $builder->where('shop_id', $shopId))
            ->whereNotNull('batch')
            ->distinct()
            ->orderBy('batch')
            ->pluck('batch')
            ->all();
    }

    /** @return Collection<int, ProductSerial> */
    public function generate(?int $productId, int $quantity, ?string $batch, bool $activate, string $addedBy, ?int $shopId): Collection
    {
        $quantity = max(1, min($quantity, self::MAX_GENERATE_QUANTITY));
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->settings()['serial_prefix'])) ?: self::DEFAULT_SETTINGS['serial_prefix'];
        $year = now()->format('Y');

        return DB::transaction(function () use ($productId, $quantity, $batch, $activate, $addedBy, $shopId, $prefix, $year): Collection {
            $created = new Collection;

            for ($i = 0; $i < $quantity; $i++) {
                $created->push($this->query()->create([
                    'product_id' => $productId,
                    'shop_id' => $shopId,
                    'added_by' => $addedBy,
                    'serial_number' => $this->uniqueValue(column: 'serial_number', make: fn (): string => $prefix.'-'.$year.'-'.$this->randomCode(self::SERIAL_RANDOM_LENGTH)),
                    'token' => $this->uniqueValue(column: 'token', make: fn (): string => $this->randomCode(self::TOKEN_LENGTH)),
                    'security_code' => $this->randomCode(self::SECURITY_CODE_LENGTH),
                    'batch' => filled($batch) ? trim($batch) : null,
                    'status' => $activate ? self::STATUS_ACTIVE : self::STATUS_INACTIVE,
                    'activated_at' => $activate ? now() : null,
                ]));
            }

            return $created;
        });
    }

    public function updateStatus(mixed $id, string $status, ?int $shopId = null): ?Model
    {
        $serial = $this->find(id: $id, shopId: $shopId);

        if ($serial === null || ! in_array($status, self::STATUSES, true)) {
            return null;
        }

        $serial->fill([
            'status' => $status,
            'activated_at' => $status === self::STATUS_ACTIVE ? ($serial->activated_at ?? now()) : $serial->activated_at,
            'revoked_at' => $status === self::STATUS_REVOKED ? now() : null,
        ])->save();

        return $serial;
    }

    public function updateFlag(mixed $id, bool $flagged, ?int $shopId = null): ?Model
    {
        $serial = $this->find(id: $id, shopId: $shopId);
        $serial?->fill(['is_flagged' => $flagged])->save();

        return $serial;
    }

    /** @return Collection<int, ProductSerial> */
    public function getForPrint(array $ids, ?int $shopId = null): Collection
    {
        return $this->query()
            ->with(['product:id,name'])
            ->whereIn('id', array_map('intval', $ids))
            ->when($shopId !== null, fn (Builder $builder) => $builder->where('shop_id', $shopId))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{result: string, serial: ?ProductSerial, previous_verifications: int}
     */
    public function verify(?string $serialNumber, ?string $token, ?string $securityCode, string $source, ?string $ip, ?string $userAgent): array
    {
        $relations = ['product', 'order:id,customer_id,is_guest,shipping_address_data,billing_address_data', 'order.customer:id,f_name,l_name'];
        $serial = match (true) {
            filled($token) => $this->query()->with($relations)->where('token', $token)->first(),
            filled($serialNumber) => $this->query()->with($relations)->where('serial_number', strtoupper(trim($serialNumber)))->first(),
            default => null,
        };

        $result = match (true) {
            $serial === null => self::RESULT_NOT_FOUND,
            $serial->status === self::STATUS_REVOKED => self::RESULT_REVOKED,
            $serial->status === self::STATUS_INACTIVE => self::RESULT_INACTIVE,
            $this->securityCodeRequired() && ! hash_equals((string) $serial->security_code, strtoupper(trim((string) $securityCode))) => self::RESULT_INVALID_CODE,
            default => self::RESULT_AUTHENTIC,
        };

        $previousVerifications = (int) ($serial?->verification_count ?? 0);

        if ($result === self::RESULT_AUTHENTIC) {
            $count = $previousVerifications + 1;
            $serial->fill([
                'verification_count' => $count,
                'first_verified_at' => $serial->first_verified_at ?? now(),
                'last_verified_at' => now(),
                'is_flagged' => $serial->is_flagged || $count > (int) $this->settings()['suspicious_scan_limit'],
            ])->save();
        }

        $this->scan->newQuery()->create([
            'product_serial_id' => $serial?->id,
            'serial_number' => $serial?->serial_number ?? mb_substr(strtoupper(trim((string) $serialNumber)), 0, 64) ?: null,
            'result' => $result,
            'source' => $source,
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
        ]);

        return [
            'result' => $result,
            'serial' => $serial,
            'previous_verifications' => $previousVerifications,
            'owner' => $result === self::RESULT_AUTHENTIC ? $this->getOwnerInfo(serial: $serial) : null,
        ];
    }

    /**
     * Who bought this bag, shown on the public verify page. The name follows the admin privacy setting.
     *
     * @return array{is_sold: bool, name: ?string, purchased_at: ?string}
     */
    public function getOwnerInfo(ProductSerial $serial, ?string $display = null): array
    {
        if ($serial->order_id === null) {
            return ['is_sold' => false, 'name' => null, 'purchased_at' => null];
        }

        $display ??= $this->settings()['owner_display'];
        $name = match ($display) {
            self::OWNER_DISPLAY_FULL => $this->getBuyerName(serial: $serial),
            self::OWNER_DISPLAY_MASKED => $this->maskName(name: $this->getBuyerName(serial: $serial)),
            default => null,
        };

        return [
            'is_sold' => true,
            'name' => $name,
            'purchased_at' => $serial->sold_at?->toDateString(),
        ];
    }

    public function getBuyerName(ProductSerial $serial): ?string
    {
        $order = $serial->order;
        if ($order === null) {
            return null;
        }

        $customerName = trim(($order->customer?->f_name ?? '').' '.($order->customer?->l_name ?? ''));
        if (! $order->is_guest && $customerName !== '') {
            return $customerName;
        }

        $address = (array) ($order->shipping_address_data ?? $order->billing_address_data ?? []);

        return filled($address['contact_person_name'] ?? null) ? trim((string) $address['contact_person_name']) : ($customerName ?: null);
    }

    /**
     * Attach printed serials that arrived on bags to a product. Each serial can belong to one product only.
     *
     * @return array{attached: array<int, string>, rejected: array<int, string>}
     */
    public function attachToProduct(Model $product, string|array|null $serialNumbers, bool $byAdmin): array
    {
        $numbers = $this->parseSerialNumbers(input: $serialNumbers);
        if ($numbers === []) {
            return ['attached' => [], 'rejected' => []];
        }

        $attached = DB::transaction(function () use ($numbers, $product, $byAdmin): array {
            $serials = $this->attachableQuery(numbers: $numbers, shopId: (int) $product->shop_id, byAdmin: $byAdmin)
                ->lockForUpdate()
                ->get();

            foreach ($serials as $serial) {
                $serial->fill([
                    'product_id' => $product->id,
                    'shop_id' => $product->shop_id,
                    'status' => self::STATUS_ACTIVE,
                    'activated_at' => $serial->activated_at ?? now(),
                ])->save();
            }

            return $serials->pluck('serial_number')->all();
        });

        return ['attached' => $attached, 'rejected' => array_values(array_diff($numbers, $attached))];
    }

    /**
     * Check serials typed on the product form before the product is saved.
     *
     * @return array{valid: array<int, string>, invalid: array<int, string>}
     */
    public function checkAttachable(string|array|null $serialNumbers, int $shopId, bool $byAdmin): array
    {
        $numbers = $this->parseSerialNumbers(input: $serialNumbers);
        $valid = $numbers === [] ? [] : $this->attachableQuery(numbers: $numbers, shopId: $shopId, byAdmin: $byAdmin)->pluck('serial_number')->all();

        return ['valid' => $valid, 'invalid' => array_values(array_diff($numbers, $valid))];
    }

    private function attachableQuery(array $numbers, int $shopId, bool $byAdmin): Builder
    {
        return $this->query()
            ->whereIn('serial_number', $numbers)
            ->whereNull('product_id')
            ->where('status', '!=', self::STATUS_REVOKED)
            ->where(fn (Builder $builder) => $byAdmin
                ? $builder->where('added_by', 'admin')->orWhere('shop_id', $shopId)
                : $builder->where('shop_id', $shopId));
    }

    /** Remove unsold serials from a product, so they can be attached to another one. */
    public function detachFromProduct(Model $product, array $serialIds): int
    {
        if ($serialIds === []) {
            return 0;
        }

        return $this->query()
            ->where('product_id', $product->id)
            ->whereNull('order_id')
            ->whereIn('id', array_map('intval', $serialIds))
            ->update(['product_id' => null, 'updated_at' => now()]);
    }

    /** Attach and detach serials from the product form in one step. */
    public function syncFromProductForm(?Model $product, array $data, bool $byAdmin): array
    {
        if ($product === null || ! array_key_exists('bag_serial_numbers', $data)) {
            return ['attached' => [], 'rejected' => []];
        }

        $this->detachFromProduct(product: $product, serialIds: (array) ($data['detach_serial_ids'] ?? []));

        return $this->attachToProduct(product: $product, serialNumbers: $data['bag_serial_numbers'], byAdmin: $byAdmin);
    }

    /** @return Collection<int, ProductSerial> */
    public function getProductSerials(int $productId): Collection
    {
        return $this->query()
            ->with(['order:id,customer_id,is_guest,shipping_address_data,billing_address_data', 'order.customer:id,f_name,l_name'])
            ->where('product_id', $productId)
            ->orderByRaw('order_id IS NULL DESC')
            ->orderBy('serial_number')
            ->get();
    }

    /** @return Collection<int, ProductSerial> */
    public function getAvailableForProduct(int $productId, int $limit = 200): Collection
    {
        return $this->query()
            ->where('product_id', $productId)
            ->whereNull('order_id')
            ->where('status', '!=', self::STATUS_REVOKED)
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'serial_number']);
    }

    /** Give each physical order line its bag serials from the product's unsold stock. */
    public function assignForOrder(int $orderId): int
    {
        if (! $this->settings()['auto_assign_on_order']) {
            return 0;
        }

        return DB::transaction(function () use ($orderId): int {
            $order = Order::query()->find($orderId, ['id', 'customer_id', 'is_guest']);
            if ($order === null) {
                return 0;
            }

            $assigned = 0;
            $details = OrderDetail::query()
                ->where('order_id', $orderId)
                ->whereNotNull('product_id')
                ->withCount('productSerials')
                ->get(['id', 'order_id', 'product_id', 'qty']);

            foreach ($details as $detail) {
                $needed = (int) $detail->qty - (int) $detail->product_serials_count;
                if ($needed <= 0) {
                    continue;
                }

                $serials = $this->query()
                    ->where('product_id', $detail->product_id)
                    ->whereNull('order_id')
                    ->where('status', '!=', self::STATUS_REVOKED)
                    ->orderBy('id')
                    ->limit($needed)
                    ->lockForUpdate()
                    ->get();

                foreach ($serials as $serial) {
                    $this->markSold(serial: $serial, order: $order, orderDetailId: $detail->id);
                    $assigned++;
                }
            }

            return $assigned;
        });
    }

    /** Hand serials back to their product when an order is canceled, failed or returned. */
    public function releaseForOrder(int $orderId): int
    {
        return $this->query()->where('order_id', $orderId)->update([
            'order_id' => null,
            'order_detail_id' => null,
            'customer_id' => null,
            'sold_at' => null,
            'updated_at' => now(),
        ]);
    }

    /**
     * Set the exact serials packed for one order line, chosen by the admin or vendor at packing time.
     *
     * @param  array<int, int|string|null>  $serialIds
     */
    public function syncOrderDetailSerials(OrderDetail $orderDetail, array $serialIds, ?int $shopId = null): bool
    {
        $serialIds = array_values(array_unique(array_filter(array_map('intval', $serialIds))));
        if (count($serialIds) > (int) $orderDetail->qty) {
            return false;
        }

        return DB::transaction(function () use ($orderDetail, $serialIds, $shopId): bool {
            $order = Order::query()->find($orderDetail->order_id, ['id', 'customer_id', 'is_guest']);
            $chosen = $this->query()
                ->whereIn('id', $serialIds)
                ->where('product_id', $orderDetail->product_id)
                ->where('status', '!=', self::STATUS_REVOKED)
                ->where(fn (Builder $builder) => $builder->whereNull('order_id')->orWhere('order_detail_id', $orderDetail->id))
                ->when($shopId !== null, fn (Builder $builder) => $builder->where('shop_id', $shopId))
                ->lockForUpdate()
                ->get();

            if ($order === null || $chosen->count() !== count($serialIds)) {
                return false;
            }

            $this->query()
                ->where('order_detail_id', $orderDetail->id)
                ->whereNotIn('id', $serialIds)
                ->update(['order_id' => null, 'order_detail_id' => null, 'customer_id' => null, 'sold_at' => null, 'updated_at' => now()]);

            foreach ($chosen->whereNull('order_id') as $serial) {
                $this->markSold(serial: $serial, order: $order, orderDetailId: $orderDetail->id);
            }

            return true;
        });
    }

    private function markSold(ProductSerial $serial, Model $order, int $orderDetailId): void
    {
        $serial->fill([
            'order_id' => $order->id,
            'order_detail_id' => $orderDetailId,
            'customer_id' => $order->is_guest ? null : $order->customer_id,
            'sold_at' => now(),
            'status' => self::STATUS_ACTIVE,
            'activated_at' => $serial->activated_at ?? now(),
        ])->save();
    }

    /** @return array<int, string> */
    private function parseSerialNumbers(string|array|null $input): array
    {
        $parts = is_array($input) ? $input : preg_split('/[\s,;]+/', (string) $input);

        return array_slice(array_values(array_unique(array_filter(array_map(
            fn ($value): string => mb_substr(strtoupper(trim((string) $value)), 0, 64),
            $parts ?: [],
        )))), 0, self::MAX_ATTACH_PER_REQUEST);
    }

    private function maskName(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        return collect(preg_split('/\s+/', trim($name)))
            ->map(fn (string $part): string => mb_substr($part, 0, 1).str_repeat('*', max(2, min(4, mb_strlen($part) - 1))))
            ->implode(' ');
    }

    public function securityCodeRequired(): bool
    {
        return (bool) $this->settings()['require_security_code'];
    }

    /** @return Collection<int, ProductSerialScan> */
    public function getScans(int $serialId, int $limit = 50): Collection
    {
        return $this->scan->newQuery()->where('product_serial_id', $serialId)->latest('id')->limit($limit)->get();
    }

    private function uniqueValue(string $column, callable $make): string
    {
        do {
            $value = $make();
        } while ($this->query()->where($column, $value)->exists());

        return $value;
    }

    private function randomCode(int $length): string
    {
        $maxIndex = strlen(self::CODE_ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, $maxIndex)];
        }

        return $code;
    }
}
