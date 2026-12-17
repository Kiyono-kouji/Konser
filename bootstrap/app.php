<?php

use App\Http\Middleware\EnsureSupabaseAdmin;
use App\Http\Middleware\EnsureSupabaseAuthenticated;
use App\Http\Middleware\ShareSupabaseUser;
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
        $middleware->web(append: [
            ShareSupabaseUser::class,
        ]);

        $middleware->alias([
            'supabase.auth' => EnsureSupabaseAuthenticated::class,
            'supabase.admin' => EnsureSupabaseAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
