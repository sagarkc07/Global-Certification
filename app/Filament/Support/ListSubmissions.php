<?php

namespace App\Filament\Support;

use App\Enums\SubmissionStatus;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * List page for a request inbox, split into New / In progress / Closed / All tabs.
 */
abstract class ListSubmissions extends ListRecords
{
    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'new' => Tab::make('New')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SubmissionStatus::New))
                ->badge(fn (): int => $this->newCount())
                ->badgeColor('info'),
            'open' => Tab::make('In progress')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', SubmissionStatus::inProgress())),
            'closed' => Tab::make('Closed')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', SubmissionStatus::closed())),
            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string
    {
        return $this->newCount() > 0 ? 'new' : 'all';
    }

    private function newCount(): int
    {
        return static::getResource()::getModel()::query()->where('status', SubmissionStatus::New)->count();
    }
}
