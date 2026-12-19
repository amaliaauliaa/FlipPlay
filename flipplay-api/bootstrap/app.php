<?php

use App\Http\Middleware\EnsureOwnsAccount;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di balik proxy hosting (Railway, dll.) request masuk lewat http internal.
        // Tanpa ini asset()/poster_url berbentuk http:// dan diblokir browser (mixed content)
        // saat frontend dibuka lewat https.
        $middleware->trustProxies(at: '*');

        // Alias middleware buatan sendiri: dipakai di routes/api.php sebagai role:creator dan owner
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'owner' => EnsureOwnsAccount::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Resource not found'], 404);
            }
        });
    })->create();
