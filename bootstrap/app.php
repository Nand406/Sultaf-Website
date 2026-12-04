<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetLocale; // <-- 1. TAMBAHKAN BARIS INI

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'midtrans/callback',
        ]);

        // <-- 2. TAMBAHKAN BLOK INI DI SINI
        $middleware->web(append: [
            SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response, \Throwable $e, Request $request) {
            if ($response->getStatusCode() !== 419) {
                return $response;
            }

            $message = 'Sesi halaman telah berakhir atau token keamanan kedaluwarsa karena halaman terlalu lama terbuka. Silakan coba kembali.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            if ($request->is('register')) {
                return redirect()->route('register')
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('error', $message);
            }

            if ($request->is('login') || $request->is('logout') || ! Auth::check()) {
                return redirect()->route('login')
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('error', 'Sesi halaman login telah berakhir atau token keamanan kedaluwarsa (419). Silakan masuk kembali.');
            }

            return redirect()->back(fallback: route('home'))
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', $message);
        });
    })->create();