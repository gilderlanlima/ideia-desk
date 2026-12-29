<?php

use App\Http\Middleware\EnforceAccountState;
use App\Http\Middleware\EnforceApiAccount;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // So o proxy da rede interna pode dizer o IP e o https do visitante
        $middleware->trustProxies(at: ['172.16.0.0/12', '10.0.0.0/8', '192.168.0.0/16']);
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->alias(['account' => EnforceAccountState::class, 'account.api' => EnforceApiAccount::class]);
        $middleware->redirectGuestsTo('/entrar');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fotos grandes demais para o servidor: avisa em vez de mostrar erro
        $exceptions->render(fn (PostTooLargeException $e) => back()->withErrors(['photos' => 'As fotos são grandes demais. Envie menos fotos por vez.']));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
