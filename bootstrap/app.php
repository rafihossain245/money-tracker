<?php

use App\Http\Middleware\AccountGate;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SuperAdminOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

// putenv() is shared by every thread of a threaded web server (Apache on
// Windows), so one request finishing could wipe another's .env mid-flight:
// random 500s, sign-outs and "Page Expired". $_ENV is per request.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Spatie's role middleware is still registered because the User model
        // carries roles, even though no money route gates on one today.
        $middleware->alias([
            'account' => AccountGate::class,
            'super-admin' => SuperAdminOnly::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('manage', 'manage/*') ? 'admin.login' : 'login'));
        $middleware->redirectUsersTo(fn () => route('money.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // PHP discards the whole request body once it exceeds post_max_size, so the form
        // arrives empty and the user gets a bare 413. Turn it into something actionable.
        $exceptions->render(function (PostTooLargeException $e, $request) {
            $message = 'The upload is too large. The server accepts up to '
                .ini_get('post_max_size').' per submission and '
                .ini_get('upload_max_filesize').' per file. Please upload a smaller file.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 413);
            }

            return redirect()->back()->with('error', $message);
        });
    })->create();
