<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Em produção o contêiner "agenda" roda: php artisan schedule:work
\Illuminate\Support\Facades\Schedule::command('mail:fetch')->everyMinute()->withoutOverlapping(10);
\Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping(10);
\Illuminate\Support\Facades\Schedule::command('sanctum:prune-expired --hours=24')->daily();
