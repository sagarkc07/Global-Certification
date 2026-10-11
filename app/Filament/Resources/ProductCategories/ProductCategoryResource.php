<?php

namespace App\Filament\Resources\ProductCategories;

use App\Filament\Resources\ProductCategories\Pages\ManageProductCategories;
use App\Models\ProductCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ProductCategoryResource extends Resource
{
    protected static ?string $model = ProductCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Categories';

    protected static ?string $modelLabel = 'category';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $recordRouteKeyName = 'id';

    public const ICON_LABELS = [
        'tv' => 'Smart TVs',
        'code' => 'Software',
        'globe' => 'Websites',
        'document' => 'ISO documents',
        'box' => 'Other',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                    if ($operation === 'create' && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            TextInput::make('slug')
                ->label('Web address')
                ->prefix('/products?category=')
                ->required()
                ->maxLength(100)
                ->alphaDash()
                ->unique(ignoreRecord: true),
            Select::make('icon')
                ->label('Type')
                ->helperText('Sets the icon and which enquiry form option is pre-selected.')
                ->options(self::ICON_LABELS)
                ->in(ProductCategory::ICONS)
                ->default('box')
                ->required()
                ->native(false),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->columns([
                TextColumn::make('name')->searchable()->weight('medium')->wrap(),
                TextColumn::make('icon')->label('Type')->formatStateUsing(fn (string $state): string => self::ICON_LABELS[$state] ?? $state)->visibleFrom('md'),
                TextColumn::make('products_count')->label('Products')->badge()->color('gray'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->disabled(fn (ProductCategory $record): bool => (int) $record->products_count > 0)
                    ->tooltip(fn (ProductCategory $record): ?string => (int) $record->products_count > 0 ? 'Move or delete its products first.' : null),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProductCategories::route('/'),
        ];
    }
}
