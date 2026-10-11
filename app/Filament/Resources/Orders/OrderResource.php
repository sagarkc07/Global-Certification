<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\HasNewSubmissionsBadge;
use App\Filament\Support\Submissions;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use UnitEnum;

class OrderResource extends Resource
{
    use HasNewSubmissionsBadge;

    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Requests';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Product requests';

    protected static ?string $modelLabel = 'product request';

    protected static ?string $recordTitleAttribute = 'name';

    public static function money(?string $amount): ?string
    {
        return $amount === null ? null : 'Rs. '.Number::format((float) $amount, maxPrecision: 0);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Product')
                            ->schema([
                                Grid::make(['default' => 2, 'md' => 4])->schema([
                                    TextEntry::make('product_name')
                                        ->label('Product')
                                        ->weight('medium')
                                        ->url(fn (Order $record): ?string => $record->product ? ProductResource::getUrl('edit', ['record' => $record->product]) : null),
                                    TextEntry::make('quantity'),
                                    TextEntry::make('unit_price')
                                        ->label('Listed price')
                                        ->formatStateUsing(fn (?string $state): ?string => self::money($state))
                                        ->placeholder('On request'),
                                    TextEntry::make('product.stock_quantity')
                                        ->label('In stock now')
                                        ->formatStateUsing(fn (int $state): string => "{$state} units")
                                        ->placeholder('Not counted')
                                        ->color(fn (Order $record): ?string => $record->exceedsStock() ? 'danger' : null)
                                        ->weight(fn (Order $record): ?string => $record->exceedsStock() ? 'bold' : null)
                                        ->helperText(fn (Order $record): ?string => $record->exceedsStock() ? 'Less than the customer asked for.' : null),
                                ]),
                                TextEntry::make('notes')->label('Customer notes')->placeholder('No notes')->prose(),
                            ]),
                        Section::make('Customer')
                            ->schema([
                                Grid::make(2)->schema([
                                    ...Submissions::contactEntries(),
                                    TextEntry::make('address')->label('Delivery address')->columnSpanFull(),
                                ]),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([Submissions::trackingSection()]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Submissions::referenceColumn(),
                TextColumn::make('name')
                    ->label('Customer')
                    ->searchable(['name', 'company', 'email', 'phone', 'product_name'])
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (Order $record): string => $record->company ?: $record->phone),
                TextColumn::make('product_name')
                    ->label('Product')
                    ->limit(40)
                    ->description(fn (Order $record): string => 'Qty '.$record->quantity)
                    ->visibleFrom('md'),
                TextColumn::make('unit_price')
                    ->label('Price')
                    ->formatStateUsing(fn (?string $state): ?string => self::money($state))
                    ->placeholder('On request')
                    ->toggleable()
                    ->visibleFrom('md'),
                Submissions::statusColumn(),
                Submissions::receivedColumn(),
            ])
            ->filters([
                Submissions::statusFilter(),
                Submissions::receivedFilter(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    Submissions::updateStatusAction(),
                    Submissions::replyAction(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInbox)
            ->emptyStateHeading('No product requests')
            ->emptyStateDescription('Order requests sent from product pages will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
