<?php

namespace App\Http\Middleware;

use App\Application\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-Key');

        if (! is_string($apiKey) || $apiKey === '') {
            return response()->json([
                'message' => 'Missing X-API-Key header.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $this->tenantContext->resolveFromApiKey($apiKey);

        return $next($request);
    }
}
