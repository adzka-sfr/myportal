<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Console\Commands\MakeSuperadmin;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withCommands([MakeSuperadmin::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperadmin::class,
            'application' => \App\Http\Middleware\EnsureApplicationAccess::class,
            'feature' => \App\Http\Middleware\EnsureFeatureAccess::class,
            'tenant' => \App\Http\Middleware\EnsureTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419 (token CSRF kedaluwarsa, mis. halaman dibiarkan terbuka terlalu lama):
        // jangan tampilkan halaman error, kembalikan ke halaman sebelumnya dengan pesan ramah.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            if ($request->routeIs('logout')) {
                return redirect()->route('login')->with('notice', 'Kamu sudah keluar dari portal.');
            }

            $previous = url()->previous();
            $target = $previous && $previous !== $request->fullUrl() ? $previous : route('login');

            return redirect()->to($target)
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'pin', 'current_password']))
                ->with('notice', 'Halaman ini sudah terlalu lama terbuka, jadi sesinya kedaluwarsa. Tidak apa-apa, silakan coba sekali lagi.');
        });
    })->create();
