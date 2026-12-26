<?php
use App\Http\Middleware\EnsureSingleSession;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\MockPortalAccess;
use App\Http\Middleware\PrincipalViewOnly;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        // Session authentication and CSRF are provided by Laravel's web middleware group.
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [EnsureSingleSession::class, PrincipalViewOnly::class]);
        $middleware->alias(['password.change' => RequirePasswordChange::class, 'mock.portal' => MockPortalAccess::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {})
    ->create();
