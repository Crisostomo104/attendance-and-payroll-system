<?php

use App\Http\Middleware\EnsurePasswordChange;
use App\Http\Middleware\LimitJsonRequestBody;
use App\Http\Middleware\RejectCrLfLoginEmail;
use App\Http\Middleware\VerifyTurnstileToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(LimitJsonRequestBody::class);
        $middleware->appendToGroup('web', EnsurePasswordChange::class);
        $middleware->prependToPriorityList(
            ThrottleRequests::class,
            RejectCrLfLoginEmail::class
        );
        $middleware->appendToPriorityList(
            ThrottleRequests::class,
            VerifyTurnstileToken::class
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
