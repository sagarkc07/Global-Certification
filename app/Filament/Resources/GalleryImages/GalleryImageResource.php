<?php

namespace App\Filament\Resources\GalleryImages;

use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Filament\Resources\GalleryImages\Pages\EditGalleryImage;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Filament\Support\WebsiteFields;
use App\Models\GalleryImage;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class GalleryImageResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Gallery';

    protected static ?string $modelLabel = 'gallery photo';

    protected static ?string $pluralModelLabel = 'gallery photos';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Photo')
                ->description('Photos rotate in the gallery on the home page and the Clients page. Drag rows in the list to change their order.')
                ->columnSpanFull()
                ->schema([
                    WebsiteFields::image('image_path', 'gallery', 'Photo', 'Any size works: every gallery card is the same portrait (3:4) shape and the photo is trimmed to fill it. Use the pencil button to choose which part shows. JPG, PNG or WebP, up to 4 MB.', '3:4')->required(),
                    TextInput::make('title')
                        ->label('Short description')
                        ->helperText('Describes the photo for search engines and screen readers, e.g. "ISO 9001 audit at a dairy in Pokhara".')
                        ->required()
                        ->maxLength(150),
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
                ImageColumn::make('image_path')->label('Photo')->disk('public')->imageHeight(48),
                TextColumn::make('title')->label('Description')->searchable()->limit(60)->wrap(),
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
            'index' => ListGalleryImages::route('/'),
            'create' => CreateGalleryImage::route('/create'),
            'edit' => EditGalleryImage::route('/{record}/edit'),
        ];
    }
}
