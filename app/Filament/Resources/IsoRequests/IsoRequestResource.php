<?php

namespace App\Filament\Resources\IsoRequests;

use App\Filament\Resources\IsoRequests\Pages\ListIsoRequests;
use App\Filament\Resources\IsoRequests\Pages\ViewIsoRequest;
use App\Filament\Support\HasNewSubmissionsBadge;
use App\Filament\Support\Submissions;
use App\Models\IsoRequest;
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
use Filament\Tables\Table;
use UnitEnum;

class IsoRequestResource extends Resource
{
    use HasNewSubmissionsBadge;

    protected static ?string $model = IsoRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Requests';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Quotation requests';

    protected static ?string $modelLabel = 'quotation request';

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Certification')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextEntry::make('standard.name')
                                        ->label('Standard')
                                        ->formatStateUsing(fn (IsoRequest $record): string => $record->standard ? "{$record->standard->code} · {$record->standard->name}" : '')
                                        ->placeholder('Not sure yet'),
                                    TextEntry::make('industry')->placeholder('—'),
                                    TextEntry::make('employees')->label('Employees')->placeholder('—'),
                                    TextEntry::make('address')->placeholder('—'),
                                ]),
                                TextEntry::make('message')->label('Message')->placeholder('No message')->prose()->columnSpanFull(),
                            ]),
                        Section::make('Contact')
                            ->schema([
                                Grid::make(2)->schema(Submissions::contactEntries('contact_name', 'company_name')),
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
            ->modifyQueryUsing(fn ($query) => $query->with('standard'))
            ->columns([
                Submissions::referenceColumn(),
                TextColumn::make('company_name')
                    ->label('Organisation')
                    ->searchable(['company_name', 'contact_name', 'email', 'phone'])
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (IsoRequest $record): string => $record->contact_name),
                TextColumn::make('standard.code')->label('Standard')->badge()->color('gray')->placeholder('Not sure')->visibleFrom('md'),
                TextColumn::make('phone')->toggleable()->visibleFrom('md'),
                Submissions::statusColumn(),
                Submissions::receivedColumn(),
            ])
            ->filters([
                Submissions::statusFilter(),
                SelectFilter::make('iso_standard_id')->label('Standard')->relationship('standard', 'code'),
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
            ->emptyStateHeading('No quotation requests')
            ->emptyStateDescription('Requests sent from the "Get a quote" form will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIsoRequests::route('/'),
            'view' => ViewIsoRequest::route('/{record}'),
        ];
    }
}
