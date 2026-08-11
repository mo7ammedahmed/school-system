<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // site_lang is set client-side by the public-site EN/عربي switcher
        // (document.cookie), so it must bypass Laravel's cookie encryption —
        // encrypted middleware would silently drop the plaintext cookie.
        $middleware->encryptCookies(except: ['site_lang']);

        // The PayTabs hosted page POSTs the payer's browser back to the
        // payments success URL with no CSRF token. The route carries no
        // token because it is a gateway return: an invoice only settles when
        // confirm() verifies the transaction against PayTabs' own API with
        // the stored server key, so a forged POST cannot mark it paid.
        //
        // The PayTabs IPN webhook is the same story, server-to-server: its
        // POST carries the HMAC Signature header instead of a CSRF token,
        // and an invoice only settles when that signature verifies. The
        // Moyasar webhook likewise carries its shared secret in the payload
        // and only settles after a constant-time check.
        $middleware->validateCsrfTokens(except: [
            // Gateway returns + webhooks + signed payment-link posts: each
            // carries its own authorization (server-side confirm, HMAC /
            // secret_token, or the signed URL) instead of a CSRF token.
            'payments/*/success',
            'payments/checkout/*',
            'payments/paytabs/webhook',
            'payments/moyasar/webhook',
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
