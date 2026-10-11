<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Support\HasNewSubmissionsBadge;
use App\Filament\Support\Submissions;
use App\Models\ContactMessage;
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
use UnitEnum;

class ContactMessageResource extends Resource
{
    use HasNewSubmissionsBadge;

    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Requests';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Messages';

    protected static ?string $modelLabel = 'message';

    protected static ?string $recordTitleAttribute = 'subject';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Message')
                            ->schema([
                                TextEntry::make('subject')->weight('medium'),
                                TextEntry::make('message')->hiddenLabel()->prose(),
                            ]),
                        Section::make('Contact')
                            ->schema([
                                Grid::make(2)->schema(Submissions::contactEntries(companyField: null)),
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
                    ->searchable(['name', 'email', 'phone', 'subject', 'message'])
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (ContactMessage $record): string => $record->email),
                TextColumn::make('subject')
                    ->limit(50)
                    ->description(fn (ContactMessage $record): string => str($record->message)->squish()->limit(70)->toString())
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
            ->emptyStateHeading('No messages')
            ->emptyStateDescription('Messages from the contact form will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }
}
