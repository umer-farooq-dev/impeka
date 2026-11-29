<?php

namespace App\Services\New;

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
    ];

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
            ->with(['product:id,name,thumbnail,thumbnail_storage_type,added_by,user_id'])
            ->when($searchValue, fn (Builder $builder) => $builder->where(function (Builder $inner) use ($searchValue): void {
                $like = '%'.$this->escapeLikeWildcards($searchValue).'%';
                $inner->where('serial_number', 'like', $like)->orWhere('batch', 'like', $like);
            }))
            ->when(! empty($filters['status']), fn (Builder $builder) => $builder->where('status', $filters['status']))
            ->when(! empty($filters['product_id']), fn (Builder $builder) => $builder->where('product_id', $filters['product_id']))
            ->when(! empty($filters['batch']), fn (Builder $builder) => $builder->where('batch', $filters['batch']))
            ->when(! empty($filters['flagged']), fn (Builder $builder) => $builder->where('is_flagged', true))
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
            ->first();

        return array_map('intval', $row?->only(['total', 'active', 'inactive', 'revoked', 'flagged']) ?? []);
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
    public function generate(int $productId, int $quantity, ?string $batch, bool $activate, string $addedBy, ?int $shopId): Collection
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
        $serial = match (true) {
            filled($token) => $this->query()->with('product')->where('token', $token)->first(),
            filled($serialNumber) => $this->query()->with('product')->where('serial_number', strtoupper(trim($serialNumber)))->first(),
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

        return ['result' => $result, 'serial' => $serial, 'previous_verifications' => $previousVerifications];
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
