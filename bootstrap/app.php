<?php

use App\Domain\Exceptions\DomainException;
use App\Domain\Exceptions\TenantNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TenantNotFoundException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], Response::HTTP_UNAUTHORIZED);
            }
        });

        $exceptions->render(function (DomainException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $status = match (true) {
                    str_contains($exception->getMessage(), 'not found') => Response::HTTP_NOT_FOUND,
                    str_contains($exception->getMessage(), 'transition') => Response::HTTP_UNPROCESSABLE_ENTITY,
                    str_contains($exception->getMessage(), 'already has') => Response::HTTP_CONFLICT,
                    str_contains($exception->getMessage(), 'Courier') => Response::HTTP_UNPROCESSABLE_ENTITY,
                    default => Response::HTTP_BAD_REQUEST,
                };

                return response()->json([
                    'message' => $exception->getMessage(),
                ], $status);
            }
        });
    })->create();
