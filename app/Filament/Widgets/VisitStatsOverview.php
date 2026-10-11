<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesVisitPeriod;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class VisitStatsOverview extends StatsOverviewWidget
{
    use UsesVisitPeriod;

    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $stats = $this->visitStats();
        $totals = $stats->totals();
        $previous = $stats->previousTotals();
        $today = $stats->today();
        $daily = collect($stats->daily());

        $perVisitor = $totals['visitors'] > 0 ? round($totals['views'] / $totals['visitors'], 1) : 0;

        return [
            $this->trend(Stat::make('Visitors', Number::format($totals['visitors'])), $totals['visitors'], $previous['visitors'])
                ->chart($daily->pluck('visitors')->all()),
            $this->trend(Stat::make('Page views', Number::format($totals['views'])), $totals['views'], $previous['views'])
                ->chart($daily->pluck('views')->all()),
            Stat::make('Pages per visitor', Number::format($perVisitor, maxPrecision: 1))
                ->description('Average for the '.$this->periodLabel()),
            Stat::make('Visitors today', Number::format($today['visitors']))
                ->description(Number::format($today['views']).' page views so far')
                ->descriptionIcon(Heroicon::OutlinedClock),
        ];
    }

    private function trend(Stat $stat, int $current, int $previous): Stat
    {
        if ($previous === 0) {
            return $stat->description($current > 0 ? 'No visits in the period before' : 'No visits yet')->color('gray');
        }

        $change = (int) round(($current - $previous) / $previous * 100);

        return $stat
            ->description(($change >= 0 ? '+' : '').$change.'% vs the period before')
            ->descriptionIcon($change >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->color($change >= 0 ? 'success' : 'danger');
    }
}
