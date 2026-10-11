<?php

namespace App\Filament\Resources\HeroSlides;

use App\Filament\Resources\HeroSlides\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\EditHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\ListHeroSlides;
use App\Filament\Support\WebsiteFields;
use App\Models\HeroSlide;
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
use Filament\Tables\Table;
use UnitEnum;

class HeroSlideResource extends Resource
{
    protected static ?string $model = HeroSlide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Hero slider';

    protected static ?string $modelLabel = 'hero slide';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Slide')
                ->description('Slides rotate at the top of the home page. Drag rows in the list to change their order.')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('eyebrow')->label('Small heading')->maxLength(80)->placeholder('Smart TVs'),
                    TextInput::make('title')->required()->maxLength(150),
                    Textarea::make('subtitle')->rows(3)->maxLength(300),
                    WebsiteFields::image('image_path', 'hero-slides', 'Background image', 'Landscape photo, ideally 1920 × 1080 px or larger. The slider is always the same height; the photo is trimmed to fill it, so keep the main subject near the centre (phones trim the sides). Use the pencil button to choose which part shows. JPG, PNG or WebP, up to 4 MB.', '16:9'),
                    Toggle::make('image_on_right')
                        ->label('Photo on the right half')
                        ->helperText('On computers the photo fills only the right side and the text sits on a plain dark background, so busy photos never make the text hard to read. Phones always show the photo behind the text.'),
                ]),
            Section::make('Buttons')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('primary_label')->label('Main button text')->maxLength(40),
                        WebsiteFields::link('primary_url', 'Main button link', 'primary_label'),
                        TextInput::make('secondary_label')->label('Second button text')->maxLength(40),
                        WebsiteFields::link('secondary_url', 'Second button link', 'secondary_label'),
                    ]),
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
                ImageColumn::make('image_path')->label('Image')->disk('public')->imageHeight(48),
                TextColumn::make('title')->searchable()->wrap()->description(fn (HeroSlide $record): ?string => $record->eyebrow),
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
            'index' => ListHeroSlides::route('/'),
            'create' => CreateHeroSlide::route('/create'),
            'edit' => EditHeroSlide::route('/{record}/edit'),
        ];
    }
}
