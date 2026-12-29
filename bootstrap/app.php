<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        // Mark expired records every hour so admin panel reflects accurate status
        $schedule->command('listings:mark-expired')->hourly();
        // Run every night at midnight to purge expired free posts
        $schedule->command('posts:purge-expired')->dailyAt('00:00');
        // Delete listings/events that have been inactive for 7+ days
        $schedule->command('listings:purge-inactive')->dailyAt('00:15');
        // Pull latest news from newsdata.io every 3 hours; command dedupes by article_id.
        // (Was every 10 minutes — that grew the table to 160k+ rows and, combined with
        // missing indexes, took the whole site down with 502s on Nov 2, 2026.)
        $schedule->command('news:fetch')->everyThreeHours()->withoutOverlapping();
        // Permanently delete news older than 7 days, keeping the table small.
        $schedule->command('news:purge-old')->everySixHours()->withoutOverlapping();
        // Pull job postings from Adzuna and events from Ticketmaster for active cities;
        // both dedupe via external_source/external_id. Ticked hourly, but each command
        // checks the admin-configured interval (Site Settings → Data Sync) and skips
        // itself unless enough time has passed — so the interval is changeable from the
        // admin panel without a deploy or a schedule-cache clear.
        $schedule->command('jobs:fetch')->hourly()->withoutOverlapping();
        $schedule->command('events:fetch')->hourly()->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);
        $middleware->alias([
            'email.verified' => \App\Http\Middleware\EnsureEmailVerified::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\CheckSiteMode::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
