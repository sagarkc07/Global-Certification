<?php

use App\Models\PageView;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs from the single cPanel cron (`schedule:run`); deletes visit statistics past their retention period.
Schedule::command('model:prune', ['--model' => [PageView::class]])->daily();
