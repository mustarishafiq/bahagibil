<?php

use App\Http\Middleware\PageHeaders;
use App\Oops;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(using: fn () => require __DIR__.'/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(PageHeaders::class);
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The page says it in English or Malay, so the server only answers with a short code.
        $say = fn (string $code, int $status) => response()->json(['error' => $code], $status);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));
        $exceptions->dontReport(Oops::class);
        $exceptions->render(fn (Oops $e) => $say($e->getMessage(), $e->status));
        $exceptions->render(fn (ThrottleRequestsException $e) => $say('slow_down', 429));
        $exceptions->render(fn (PostTooLargeException $e) => $say('bad_photo', 413));
        $exceptions->render(fn (ValidationException $e) => $say('check_fields', 422));
    })
    ->create();
