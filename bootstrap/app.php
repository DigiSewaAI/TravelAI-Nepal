<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // FIX-11: Trust proxies — deployment assumption: production
        // runs behind Cloudflare/nginx reverse proxy (documented)
        $middleware->trustProxies(at: '*');

        // ✅ Register admin and localize middleware aliases
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'localize' => \App\Http\Middleware\Localization::class,
            'feature' => \App\Http\Middleware\EnsureFeatureAccess::class,
            'feature.flag' => \App\Http\Middleware\FeatureFlagMiddleware::class,
        // 🆕 Subscription Check Middleware
            'provider.active' => \App\Http\Middleware\EnsureProviderHasActiveSubscription::class,

        ]);

        // ✅ WEB GROUP मा Localization + Timezone Middleware added (सबै web routes मा apply हुन्छ)
        $middleware->web(append: [
            \App\Http\Middleware\Localization::class,
            \App\Http\Middleware\NoIndexAuthenticated::class,
            \App\Http\Middleware\SetUserTimezone::class,
        ]);

        // CSRF exception: Stripe webhook authenticates via Stripe-Signature
        $middleware->validateCsrfTokens(except: [
            'webhook/stripe',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withSchedule(function (Schedule $schedule): void {
        // 🆕 Daily check for expiring/expired subscriptions
        $schedule->command('subscriptions:check-expiry')->dailyAt('09:00');
    })
    ->create();