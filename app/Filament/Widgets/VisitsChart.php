<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesVisitPeriod;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class VisitsChart extends ChartWidget
{
    use UsesVisitPeriod;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return 'Visitors and page views';
    }

    public function getDescription(): string
    {
        return ucfirst($this->periodLabel()).', counted in Nepal time. Staff and search engine bots are not counted.';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $daily = collect($this->visitStats()->daily());
        $long = $daily->count() > 31;

        return [
            'datasets' => [
                [
                    'label' => 'Visitors',
                    'data' => $daily->pluck('visitors')->values()->all(),
                    'borderColor' => '#0071e3',
                    'backgroundColor' => 'rgba(0, 113, 227, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => $long ? 0 : 2,
                    'borderWidth' => 2,
                ],
                [
                    'label' => 'Page views',
                    'data' => $daily->pluck('views')->values()->all(),
                    'borderColor' => '#94abca',
                    'backgroundColor' => 'transparent',
                    'borderDash' => [4, 4],
                    'tension' => 0.35,
                    'pointRadius' => 0,
                    'borderWidth' => 1.5,
                ],
            ],
            'labels' => $daily->keys()->map(fn (string $date): string => CarbonImmutable::parse($date)->format('j M'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => [
                'legend' => ['position' => 'bottom', 'labels' => ['usePointStyle' => true, 'pointStyle' => 'circle', 'boxWidth' => 7, 'boxHeight' => 7, 'padding' => 18]],
            ],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8]],
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'border' => ['display' => false]],
            ],
        ];
    }
}
