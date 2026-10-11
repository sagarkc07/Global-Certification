<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\Submissions;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestProductRequests extends TableWidget
{
    protected static bool $isDiscovered = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest product requests')
            ->query(Order::query()->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Customer')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (Order $record): string => $record->quantity.' × '.$record->product_name),
                Submissions::statusColumn()->sortable(false),
                Submissions::receivedColumn()->sortable(false),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('all')->label('View all')->link()->url(OrderResource::getUrl('index')),
            ])
            ->emptyStateHeading('No product requests yet')
            ->emptyStateDescription(null);
    }
}
