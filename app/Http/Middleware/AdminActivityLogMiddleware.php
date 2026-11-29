<?php

namespace App\Http\Middleware;

use App\Services\New\AdminActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminActivityLogMiddleware
{
    public function __construct(private readonly AdminActivityLogService $adminActivityLogService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (auth('admin')->check() && $this->adminActivityLogService->shouldLogRequest($request)) {
            $this->adminActivityLogService->record(
                adminId: (int) auth('admin')->id(),
                action: $request->route()?->getName() ?: $request->route()?->uri() ?: 'unknown',
                request: $request,
                statusCode: $response->getStatusCode(),
                subject: $this->adminActivityLogService->getRouteSubject($request),
            );
        }

        return $response;
    }
}
