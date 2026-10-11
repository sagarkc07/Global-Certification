<?php

namespace App\Filament\Widgets;

class TopPages extends RankedListWidget
{
    protected function heading(): string
    {
        return 'Most viewed pages';
    }

    protected function valueLabel(): string
    {
        return 'Views';
    }

    protected function rows(): array
    {
        return $this->visitStats()->topPages();
    }
}
