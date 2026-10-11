<?php

namespace App\Filament\Resources\Clients;

use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Support\WebsiteFields;
use App\Models\Client;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Company')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')->label('Company name')->required()->maxLength(255),
                        TextInput::make('industry')->maxLength(100)->placeholder('Manufacturing'),
                    ]),
                    TextInput::make('website')->url()->maxLength(255)->placeholder('https://'),
                    Textarea::make('case_note')
                        ->label('Result or project note')
                        ->helperText('Optional. Shown on the Clients page, e.g. "ISO 9001 certified in four months."')
                        ->rows(2)
                        ->maxLength(500),
                ]),
            Section::make('Logo')
                ->description('No logo? Leave it empty: the website shows a tidy monogram with the company name instead.')
                ->columnSpanFull()
                ->schema([
                    WebsiteFields::image('logo_path', 'clients', 'Logo', 'Any size or shape works: logos are scaled to fit the same box without cropping. Transparent PNG or WebP looks best; JPG is fine too. Up to 4 MB.'),
                    Toggle::make('logo_has_name')
                        ->label('The logo already includes the company name')
                        ->helperText('Leave off for symbol-only logos, so the name is printed under the logo.'),
                ]),
            Section::make('Visibility')
                ->columnSpanFull()
                ->schema([
                    Toggle::make('show_on_home')->label('Show on the home page')->default(true),
                    WebsiteFields::visible('Show on the Clients page'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public')->imageHeight(36),
                TextColumn::make('name')->searchable()->wrap()->description(fn (Client $record): ?string => $record->industry),
                ToggleColumn::make('show_on_home')->label('Home page')->visibleFrom('md'),
                ToggleColumn::make('is_active')->label('Visible')->visibleFrom('md'),
            ])
            ->filters([
                TernaryFilter::make('show_on_home')->label('On home page'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClients::route('/'),
            'create' => CreateClient::route('/create'),
            'edit' => EditClient::route('/{record}/edit'),
        ];
    }
}
