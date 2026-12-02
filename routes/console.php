<?php

use App\Models\ActivityLog;
use App\Services\SitemapBuilder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('inventory:low-stock-digest')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('couriers:sync')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('catalogs:prune')->weekly()->sundays()->at('03:30')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [ActivityLog::class]])->daily()->at('04:00');
Schedule::command('queue:prune-failed', ['--hours' => 24 * 14])->daily()->at('03:45');
Schedule::call(fn () => app(SitemapBuilder::class)->regenerate())
    ->name('sitemap:regenerate')
    ->dailyAt('02:15')
    ->withoutOverlapping();
