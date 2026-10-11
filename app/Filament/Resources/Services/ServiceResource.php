<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Support\WebsiteFields;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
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

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'service card';

    protected static ?string $navigationLabel = 'What we do';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Service card')
                ->description('Shown in the "What we do" section of the home page.')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')->required()->maxLength(100),
                    Textarea::make('summary')->required()->rows(3)->maxLength(300),
                    WebsiteFields::image('image_path', 'services', 'Image', 'Any size works: every service card shows its image in the same 4:3 frame, trimmed to fill it. Use the pencil button to choose which part shows. JPG, PNG or WebP, up to 4 MB.', '4:3'),
                    Grid::make(2)->schema([
                        TextInput::make('link_label')->label('Link text')->default('Explore more')->maxLength(40),
                        WebsiteFields::link('link_url', 'Link'),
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
                TextColumn::make('title')->searchable()->wrap()->description(fn (Service $record): string => str($record->summary)->limit(80)->toString()),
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
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
