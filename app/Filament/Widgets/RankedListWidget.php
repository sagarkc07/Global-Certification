<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesVisitPeriod;
use Filament\Widgets\Widget;

/**
 * A ranked list with proportional bars, e.g. most viewed pages.
 */
abstract class RankedListWidget extends Widget
{
    use UsesVisitPeriod;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.widgets.ranked-list';

    abstract protected function heading(): string;

    abstract protected function valueLabel(): string;

    /**
     * @return array<int, array{label: string, value: int, url?: string}>
     */
    abstract protected function rows(): array;

    protected function emptyMessage(): string
    {
        return 'No visits recorded in this period yet.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $rows = $this->rows();

        return [
            'heading' => $this->heading(),
            'valueLabel' => $this->valueLabel(),
            'rows' => $rows,
            'max' => max([1, ...array_column($rows, 'value')]),
            'emptyMessage' => $this->emptyMessage(),
        ];
    }
}
