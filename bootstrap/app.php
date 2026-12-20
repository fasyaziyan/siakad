<?php

use App\Http\Middleware\Ceklevel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'ceklevel' => Ceklevel::class,
        ]);

        // Sama seperti Kernel lama: grup api dibatasi 60 request per menit.
        $middleware->throttleApi('60,1');

        // Dulu RedirectIfAuthenticated mengarahkan user yang sudah login ke "/".
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
