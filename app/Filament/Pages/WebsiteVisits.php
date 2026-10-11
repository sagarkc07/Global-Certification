<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\TopPages;
use App\Filament\Widgets\TopProducts;
use App\Filament\Widgets\TopReferrers;
use App\Filament\Widgets\VisitorDevices;
use App\Filament\Widgets\VisitsChart;
use App\Filament\Widgets\VisitStatsOverview;
use App\Support\VisitStats;
use BackedEnum;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class WebsiteVisits extends Dashboard
{
    use HasFiltersForm;

    protected static string $routePath = '/visits';

    protected static ?string $slug = 'visits';

    protected static ?string $title = 'Website visits';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Insights';

    protected static ?int $navigationSort = 1;

    public function getSubheading(): string
    {
        return 'Real visits to the public website, counted without cookies. Staff and search engine bots are left out.';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            ToggleButtons::make('period')
                ->hiddenLabel()
                ->options(VisitStats::PERIODS)
                ->default(30)
                ->inline()
                ->grouped(),
        ])->columns(1);
    }

    public function getWidgets(): array
    {
        return [
            VisitStatsOverview::class,
            VisitsChart::class,
            TopPages::class,
            TopReferrers::class,
            TopProducts::class,
            VisitorDevices::class,
        ];
    }
}
