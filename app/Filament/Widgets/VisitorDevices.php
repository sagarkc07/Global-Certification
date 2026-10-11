<?php

namespace App\Filament\Widgets;

class VisitorDevices extends RankedListWidget
{
    protected function heading(): string
    {
        return 'Devices';
    }

    protected function valueLabel(): string
    {
        return 'Visitors';
    }

    protected function rows(): array
    {
        $devices = $this->visitStats()->devices();

        if (array_sum($devices) === 0) {
            return [];
        }

        $rows = [];

        foreach ($devices as $label => $value) {
            $rows[] = ['label' => $label, 'value' => $value];
        }

        return $rows;
    }
}
