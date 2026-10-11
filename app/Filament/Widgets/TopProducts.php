<?php

namespace App\Filament\Widgets;

class TopProducts extends RankedListWidget
{
    protected function heading(): string
    {
        return 'Most viewed products';
    }

    protected function valueLabel(): string
    {
        return 'Views';
    }

    protected function rows(): array
    {
        return $this->visitStats()->topProducts();
    }

    protected function emptyMessage(): string
    {
        return 'No product pages viewed in this period yet.';
    }
}
