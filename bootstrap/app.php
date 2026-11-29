<?php

use App\Support\IntegrationResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'integration.key' => \App\Http\Middleware\VerifyIntegrationKey::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* route answers with JSON in the B5 format.
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());

        // Errors from StockMovementService (insufficient stock, unknown sku, etc.) → 422 (B9).
        $exceptions->render(function (\App\Exceptions\StockMovementException $e) {
            return IntegrationResponse::error($e->getMessage(), $e->errors, 422);
        });
        $exceptions->render(function (ValidationException $e, Request $r) {
            if ($r->is('api/*')) {
                return IntegrationResponse::error($e->getMessage(), $e->errors(), 422);
            }
        });
        $exceptions->render(function (AuthenticationException $e, Request $r) {
            if ($r->is('api/*')) {
                return IntegrationResponse::error('Unauthenticated', [], 401);
            }
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $r) {
            if ($r->is('api/*')) {
                return IntegrationResponse::error('Not found', [], 404);
            }
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $r) {
            if ($r->is('api/*')) {
                return IntegrationResponse::error($e->getMessage() ?: 'Error', [], $e->getStatusCode());
            }
        });
    })->create();
