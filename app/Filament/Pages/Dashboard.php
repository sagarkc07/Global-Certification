<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LatestProductRequests;
use App\Filament\Widgets\LatestQuotationRequests;
use App\Filament\Widgets\RequestsOverview;
use App\Filament\Widgets\VisitsChart;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Str;

class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        $hour = (int) now(config('site.timezone'))->format('G');
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };

        $user = auth()->user();

        return $user instanceof User ? $greeting.', '.Str::before($user->name, ' ') : $greeting;
    }

    public function getSubheading(): string
    {
        return now(config('site.timezone'))->format('l, j F Y').' · Here is what is happening on your website.';
    }

    public function getWidgets(): array
    {
        return [
            RequestsOverview::class,
            VisitsChart::class,
            LatestQuotationRequests::class,
            LatestProductRequests::class,
        ];
    }
}
