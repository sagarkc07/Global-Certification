<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RecordPageView;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'track-visits' => RecordPageView::class,
        ]);
        $middleware->append(SecurityHeaders::class);
        $middleware->trustHosts();
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['security_answer', 'answer']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpExceptionInterface $e, Request $request): ?RedirectResponse {
            $errorField = [
                'contact.store' => 'form_token',
                'enquiries.store' => 'form_token',
                'iso-requests.store' => 'form_token',
                'orders.store' => 'form_token',
                'login.store' => 'username',
                'password.email' => 'email',
                'password.update' => 'email',
                'password.question.find' => 'login',
                'password.question.reset' => 'answer',
            ][$request->route()?->getName() ?? ''] ?? null;

            if ($errorField === null || ! in_array($e->getStatusCode(), [419, 429], true) || $request->expectsJson()) {
                return null;
            }

            $message = $e->getStatusCode() === 419
                ? __('This page was open for a long time, so it has been refreshed. Please check your details and send again.')
                : __('Too many attempts. Please wait a minute and try again.');

            return back()
                ->withInput($request->except(['_token', 'form_token', 'company_website', 'password', 'password_confirmation', 'answer']))
                ->withErrors([$errorField => $message]);
        });
    })->create();
