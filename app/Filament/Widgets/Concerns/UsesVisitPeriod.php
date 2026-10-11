<?php

namespace App\Filament\Widgets\Concerns;

use App\Support\VisitStats;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Reads the period picked on the "Website visits" page; elsewhere it shows the last 30 days.
 */
trait UsesVisitPeriod
{
    use InteractsWithPageFilters;

    protected function visitStats(): VisitStats
    {
        return VisitStats::forPeriod($this->pageFilters['period'] ?? 30);
    }

    protected function periodLabel(): string
    {
        return strtolower(VisitStats::PERIODS[$this->visitStats()->days]);
    }
}
