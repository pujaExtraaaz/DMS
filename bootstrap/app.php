<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'dms.module' => \App\Http\Middleware\EnforceDmsModuleAction::class,
            'branch.scope' => \App\Http\Middleware\SetUserBranchScope::class,
            'tally.workspace' => \App\Http\Middleware\BindTallyWorkspace::class,
        ]);

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SetUserBranchScope::class,
            \App\Http\Middleware\SyncBooksWorkspace::class,
            \App\Http\Middleware\UppercaseNameInputs::class,
            \App\Http\Middleware\RememberListingFilters::class,
            \App\Http\Middleware\EnforceDmsModuleAction::class,
        ]);

        $middleware->appendToGroup('api', [
            \App\Http\Middleware\UppercaseNameInputs::class,
        ]);

        $middleware->trustProxies(at: '*');

        // A stale session must still be able to leave the app and land on login.
        $middleware->validateCsrfTokens(except: [
            'logout',
            'api/tally-connector/*',
            'api/essl/*',
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Windows/XAMPP: a broken Monolog stream must not replace the real exception
        // (and must not recurse while trying to log the logging failure).
        $exceptions->report(function (\UnexpectedValueException $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'Writing to the log file failed')
                || str_contains($message, 'Exclusive locks are not supported')
                || str_contains($message, 'Bad file descriptor')) {
                return false;
            }
        });

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Page expired.'], 419);
            }

            return redirect()->route('login');
        });
    })->create();
