<?php

use App\Http\Middleware\ApplyRedirects;
use App\Http\Middleware\CheckMaintenance;
use App\Http\Middleware\RejectHoneypot;
use App\Http\Middleware\SetLocale;
use App\Models\NotFoundHit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account.index'));
        // Global so unmatched paths (e.g. /old-lawn) still redirect from DB.
        $middleware->prepend(ApplyRedirects::class);
        $middleware->web(append: [
            SetLocale::class,
            CheckMaintenance::class,
        ]);
        $middleware->alias([
            'honeypot' => RejectHoneypot::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/pathao',
            'webhooks/steadfast',
            'webhooks/carrybee',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                NotFoundHit::record($request->getRequestUri(), $request->headers->get('referer'));
            }

            return null;
        });
    })->create();
