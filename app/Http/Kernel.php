<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    // Middleware global
    protected $middleware = [
        \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    // Grup middleware
    protected $middlewareGroups = [
        'web' => [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
        'api' => [
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    // Alias middleware (dipanggil dengan string di route)
    protected $middlewareAliases = [
        'role'                 => \App\Http\Middleware\RoleMiddleware::class,
        'prevent-back-history' => \App\Http\Middleware\PreventBackHistory::class,
    ];

    // Kompat Laravel lama (boleh ada bareng)
    protected $routeMiddleware = [
        'role'                 => \App\Http\Middleware\RoleMiddleware::class,
        'prevent-back-history' => \App\Http\Middleware\PreventBackHistory::class,
    ];
}
