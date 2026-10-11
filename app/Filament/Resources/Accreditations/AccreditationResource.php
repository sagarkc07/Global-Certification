<?php

namespace App\Filament\Resources\Accreditations;

use App\Filament\Resources\Accreditations\Pages\CreateAccreditation;
use App\Filament\Resources\Accreditations\Pages\EditAccreditation;
use App\Filament\Resources\Accreditations\Pages\ListAccreditations;
use App\Filament\Support\WebsiteFields;
use App\Models\Accreditation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class AccreditationResource extends Resource
{
    protected static ?string $model = Accreditation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Accreditation logos';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Accreditation')
                ->description('Shown as "Accredited by" on the home page and the ISO pages. Only add marks you hold a valid licence for: the IAF MLA mark may only be used by bodies accredited by an IAF MLA signatory, under its rules, and the ISO logo may not be used by certification bodies at all.')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')->label('Accreditation body or scheme')->required()->maxLength(150),
                        TextInput::make('reference')->label('Accreditation number')->maxLength(100)->placeholder('e.g. Reg. No. CB-123'),
                    ]),
                    WebsiteFields::image('logo_path', 'accreditations', 'Logo', 'The official mark as supplied by the accreditation body. PNG or WebP with a transparent background works best.'),
                    WebsiteFields::link('url', 'Verification link')
                        ->placeholder('https://')
                        ->helperText('Optional. A page where visitors can verify your accreditation.'),
                    WebsiteFields::visible(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public')->imageHeight(40),
                TextColumn::make('name')->searchable()->wrap()->description(fn (Accreditation $record): ?string => $record->reference),
                ToggleColumn::make('is_active')->label('Visible')->visibleFrom('md'),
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
            'index' => ListAccreditations::route('/'),
            'create' => CreateAccreditation::route('/create'),
            'edit' => EditAccreditation::route('/{record}/edit'),
        ];
    }
}
