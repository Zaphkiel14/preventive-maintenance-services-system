<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\LimitFailedApiAuthentication;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['abilities' => CheckAbilities::class]);

        // Every signed-in web request, Livewire updates included: a deactivated account is signed out, and a changed
        // password ends the account's other sessions.
        $middleware->web(append: [EnsureUserIsActive::class, AuthenticateSession::class]);

        // Middleware priority would otherwise run auth first, and its 401 would never reach the limiter.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: LimitFailedApiAuthentication::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // API errors carry the status text only, even with APP_DEBUG on: no exception class, message or trace.
        $exceptions->render(function (Throwable $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') || $exception instanceof ValidationException || $exception instanceof HttpResponseException) {
                return null;
            }

            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };

            return response()->json(
                ['message' => Response::$statusTexts[$status] ?? 'Error'],
                $status,
                $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [],
            );
        });
    })->create();
