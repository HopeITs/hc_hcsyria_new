<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The projects that came from the Micro follow its facts overnight (its story, skills and names are only pointed at).
Schedule::command('micro:sync-stories')->dailyAt('02:30')->withoutOverlapping();
