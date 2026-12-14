<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureOwnerFeature;
use App\Http\Middleware\EnsureStoreOwner;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'active.user' => EnsureActiveUser::class,
            'store.owner' => EnsureStoreOwner::class,
            'owner.feature' => EnsureOwnerFeature::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // روتات الـ API اللي تعتمد على الجلسة (تسجيل الدخول، المستخدم، لوحة المحل).
        // الروتات العامة في api.php ما تستخدمه، فتبقى بدون جلسة وبدون كوكيز.
        $middleware->group('api-session', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            PreventRequestForgery::class,
        ]);

        // زائر غير مسجّل على مسارات الـ CMS يروح لصفحة دخول الأدمن (مافي route اسمه login).
        // وزائر غير مسجّل على صفحات لوحة صاحب المحل (places/*) يروح لـ /places/login.
        $middleware->redirectGuestsTo(fn (Request $request) =>
            $request->is('cms/*')
                ? route('view.login', ['guard' => 'admins'])
                : ($request->is('places/*') ? route('places.login') : null)
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // مسارات api/* ترجع JSON دائماً (401 بدل redirect لصفحة login غير موجودة).
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();