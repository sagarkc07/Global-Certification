<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\IsoRequests\IsoRequestResource;
use App\Filament\Support\Submissions;
use App\Models\IsoRequest;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestQuotationRequests extends TableWidget
{
    protected static bool $isDiscovered = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest quotation requests')
            ->query(IsoRequest::query()->with('standard')->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('company_name')
                    ->label('Organisation')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (IsoRequest $record): string => $record->standard->code ?? 'Standard not chosen'),
                Submissions::statusColumn()->sortable(false),
                Submissions::receivedColumn()->sortable(false),
            ])
            ->recordUrl(fn (IsoRequest $record): string => IsoRequestResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('all')->label('View all')->link()->url(IsoRequestResource::getUrl('index')),
            ])
            ->emptyStateHeading('No quotation requests yet')
            ->emptyStateDescription(null);
    }
}
