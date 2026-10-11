<?php

namespace App\Filament\Widgets;

class TopReferrers extends RankedListWidget
{
    protected function heading(): string
    {
        return 'Where visitors come from';
    }

    protected function valueLabel(): string
    {
        return 'Visitors';
    }

    protected function rows(): array
    {
        return $this->visitStats()->referrers();
    }

    protected function emptyMessage(): string
    {
        return 'No visits from other websites yet. Visitors who type the address or use a bookmark are not listed.';
    }
}
