<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
 * Harmonogram zadań pod dhosting.pl EWH (jeden wpis CRON w dPanelu uruchamiający schedule:run co minutę).
 */

// 1. Przetwarzanie lekkiej kolejki (maile, zadania w tle) bez stałego daemona Supervisor
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(2);

// 2. Codzienna regeneracja mapy witryny sitemap.xml
Schedule::command('cms:sitemap:generate')
    ->dailyAt('01:30');

// 3. Automatyczna retencja RODO — usuwanie przeterminowanych zgłoszeń kontaktowych
Schedule::command('cms:rodo:prune-submissions')
    ->dailyAt('02:00');

// 4. Nocny szyfrowany backup (MySQL + media → S3 EU) i czyszczenie wg retencji GFS
Schedule::command('backup:clean')
    ->dailyAt('02:15');

Schedule::command('backup:run')
    ->dailyAt('02:30');

// 5. Czyszczenie przeterminowanych sesji / starych rekordów
Schedule::command('model:prune')
    ->dailyAt('03:00');
