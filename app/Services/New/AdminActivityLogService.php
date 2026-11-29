<?php

namespace App\Services\New;

use App\Models\AdminActivityLog;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminActivityLogService extends BaseService
{
    public const ACTION_LOGIN = 'auth.login';

    public const ACTION_LOGOUT = 'auth.logout';

    public const ACTION_TWO_FACTOR_FAILED = 'auth.two-factor-failed';

    private const LOGGED_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(AdminActivityLog $adminActivityLog)
    {
        parent::__construct($adminActivityLog);
    }

    public function isEnabled(): bool
    {
        return (bool) AdminActivityLog::settings()['status'];
    }

    public function shouldLogRequest(Request $request): bool
    {
        return in_array($request->method(), self::LOGGED_METHODS, true) && $this->isEnabled();
    }

    public function record(?int $adminId, string $action, Request $request, ?int $statusCode = null, array $subject = []): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        try {
            $this->query()->create([
                'admin_id' => $adminId,
                'action' => mb_substr($action, 0, 150),
                'method' => $request->method(),
                'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
                'subject' => $subject !== [] ? $subject : null,
                'status_code' => $statusCode,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Admin activity log write failed', ['error' => $exception->getMessage()]);
        }
    }

    /** Route parameters only, never form input, so passwords and keys are never stored. */
    public function getRouteSubject(Request $request): array
    {
        return collect($request->route()?->parameters() ?? [])
            ->filter(fn (mixed $value): bool => is_scalar($value))
            ->map(fn (mixed $value): string => mb_substr((string) $value, 0, 100))
            ->all();
    }

    public function getList(array $filters = [], int|string $dataLimit = DEFAULT_DATA_LIMIT): LengthAwarePaginator
    {
        return $this->query()
            ->with('admin:id,name,email')
            ->when(! empty($filters['admin_id']), fn (Builder $builder) => $builder->where('admin_id', $filters['admin_id']))
            ->when(! empty($filters['search']), fn (Builder $builder) => $builder->where(function (Builder $inner) use ($filters): void {
                $like = '%'.$this->escapeLikeWildcards($filters['search']).'%';
                $inner->where('action', 'like', $like)->orWhere('path', 'like', $like);
            }))
            ->when(! empty($filters['from']), fn (Builder $builder) => $builder->whereDate('created_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $builder) => $builder->whereDate('created_at', '<=', $filters['to']))
            ->orderByDesc('id')
            ->paginate(perPage: (int) $dataLimit)
            ->appends(array_filter($filters));
    }
}
