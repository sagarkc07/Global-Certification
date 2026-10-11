<?php

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Support\WebsiteFields;
use App\Models\TeamMember;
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

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Our team';

    protected static ?string $modelLabel = 'expert';

    protected static ?string $pluralModelLabel = 'experts';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profile')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('role')->label('Position')->required()->maxLength(255)->placeholder('Lead Auditor'),
                    ]),
                    Textarea::make('bio')
                        ->label('Short description')
                        ->helperText('One or two sentences about experience and qualifications.')
                        ->rows(2)
                        ->maxLength(500),
                    Textarea::make('message')
                        ->label('Message to clients')
                        ->helperText('Shown as a quote, in their own words.')
                        ->rows(3)
                        ->maxLength(1000),
                ]),
            Section::make('Photo')
                ->description('A real, friendly head-and-shoulders photo works best. Without a photo the website shows their initials.')
                ->columnSpanFull()
                ->schema([
                    WebsiteFields::image('photo_path', 'team', 'Photo', 'Any size works: photos are shown in a portrait (4:5) frame, trimmed from the top down. Use the pencil button to choose which part shows. JPG, PNG or WebP, up to 4 MB.', '4:5'),
                ]),
            Section::make('Visibility')
                ->columnSpanFull()
                ->schema([
                    Toggle::make('show_on_home')->label('Show in "Our experts" on the home page')->default(true),
                    WebsiteFields::visible('Show on the About us page'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo_path')->label('Photo')->disk('public')->circular()->imageHeight(36),
                TextColumn::make('name')->searchable()->wrap()->description(fn (TeamMember $record): string => $record->role),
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
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
