<?php

namespace App\Filament\Resources\Enquiries;

use App\Enums\EnquiryService;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\HasNewSubmissionsBadge;
use App\Filament\Support\Submissions;
use App\Models\Enquiry;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class EnquiryResource extends Resource
{
    use HasNewSubmissionsBadge;

    protected static ?string $model = Enquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Requests';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Enquiries';

    protected static ?string $pluralModelLabel = 'enquiries';

    protected static ?string $recordTitleAttribute = 'name';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Enquiry')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextEntry::make('service')->badge()->color('gray'),
                                    TextEntry::make('product.name')
                                        ->label('Product')
                                        ->placeholder('—')
                                        ->url(fn (Enquiry $record): ?string => $record->product ? ProductResource::getUrl('edit', ['record' => $record->product]) : null),
                                ]),
                                TextEntry::make('message')->prose(),
                            ]),
                        Section::make('Contact')
                            ->schema([
                                Grid::make(2)->schema(Submissions::contactEntries()),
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
            ->modifyQueryUsing(fn ($query) => $query->with('product'))
            ->columns([
                Submissions::referenceColumn(),
                TextColumn::make('name')
                    ->searchable(['name', 'company', 'email', 'phone', 'message'])
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (Enquiry $record): string => $record->company ?: $record->email),
                TextColumn::make('service')
                    ->badge()
                    ->color('gray')
                    ->description(fn (Enquiry $record): ?string => $record->product?->name)
                    ->visibleFrom('md'),
                TextColumn::make('message')->limit(60)->toggleable()->color('gray')->visibleFrom('md'),
                Submissions::statusColumn(),
                Submissions::receivedColumn(),
            ])
            ->filters([
                Submissions::statusFilter(),
                SelectFilter::make('service')->options(EnquiryService::class),
                TernaryFilter::make('product_id')->label('About a product')->nullable(),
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
            ->emptyStateHeading('No enquiries')
            ->emptyStateDescription('Enquiries from the contact page and product pages will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'view' => ViewEnquiry::route('/{record}'),
        ];
    }
}
