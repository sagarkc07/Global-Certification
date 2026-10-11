<?php

namespace App\Filament\Resources\Products;

use App\Enums\PanelType;
use App\Enums\SmartPlatform;
use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Support\WebsiteFields;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    // Admin URLs use the id, so editing the slug never breaks the page being edited.
    protected static ?string $recordRouteKeyName = 'id';

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'brand', 'model_number'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Product')
                            ->schema([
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
                                    ->prefix('/products/')
                                    ->required()
                                    ->maxLength(150)
                                    ->alphaDash()
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Filled in from the name. Avoid changing it once the product is live, or old links stop working.'),
                                Textarea::make('short_description')
                                    ->label('Short description')
                                    ->required()
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->helperText('One or two sentences shown on product cards and in Google results.'),
                                Textarea::make('description')
                                    ->label('Full description')
                                    ->rows(8)
                                    ->maxLength(10000)
                                    ->helperText('Shown on the product page. Leave an empty line between paragraphs.'),
                            ]),
                        Section::make('Photos')
                            ->description('Every photo is shown in the same 4:3 frame, so any size or shape fits.')
                            ->schema([
                                WebsiteFields::image('image_path', 'products', 'Main photo', 'Shown on product cards and first on the product page. JPG, PNG or WebP, up to 4 MB.', '4:3'),
                                WebsiteFields::images('gallery', 'products', 'More photos', 8, 'Up to 8 extra photos. Drag to change their order. JPG, PNG or WebP, up to 4 MB each.'),
                            ]),
                        Section::make('Highlights and specifications')
                            ->collapsible()
                            ->schema([
                                TagsInput::make('highlights')
                                    ->placeholder('Type a highlight and press Enter')
                                    ->helperText('Short selling points, e.g. "Dolby Vision" or "2-year warranty".')
                                    ->reorderable()
                                    ->nestedRecursiveRules(['max:120']),
                                KeyValue::make('specifications')
                                    ->keyLabel('Specification')
                                    ->valueLabel('Value')
                                    ->addActionLabel('Add specification')
                                    ->reorderable(),
                            ]),
                        Section::make('Smart TV details')
                            ->description('Only for TVs. These power the filters on the Products page.')
                            ->collapsible()
                            ->collapsed(fn (?Product $record): bool => $record?->isTv() !== true)
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('brand')->maxLength(60)->placeholder('Samsung'),
                                    TextInput::make('model_number')->label('Model number')->maxLength(60),
                                    TextInput::make('screen_size')->label('Screen size')->numeric()->integer()->minValue(10)->maxValue(150)->suffix('inches'),
                                    TextInput::make('refresh_rate')->label('Refresh rate')->numeric()->integer()->minValue(30)->maxValue(480)->suffix('Hz'),
                                    Select::make('resolution')->options(TvResolution::class),
                                    Select::make('panel_type')->label('Panel')->options(PanelType::class),
                                    Select::make('smart_platform')->label('Smart platform')->options(SmartPlatform::class),
                                ]),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Status')
                            ->schema([
                                WebsiteFields::visible(),
                                Toggle::make('is_featured')->label('Featured')->helperText('Featured products are listed first.'),
                            ]),
                        Section::make('Category')
                            ->schema([
                                Select::make('product_category_id')
                                    ->label('Category')
                                    ->relationship('category', 'name', fn ($query) => $query->ordered())
                                    ->required()
                                    ->preload()
                                    ->native(false),
                            ]),
                        Section::make('Price and stock')
                            ->schema([
                                TextInput::make('price')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(9999999999)
                                    ->prefix('Rs.')
                                    ->helperText('Leave empty to show "Price on request".'),
                                TextInput::make('price_note')
                                    ->label('Price note')
                                    ->maxLength(100)
                                    ->placeholder('Incl. VAT and installation'),
                                TextInput::make('stock_quantity')
                                    ->label('Quantity in stock')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(1000000)
                                    ->suffix('units')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                                        if (is_numeric($state)) {
                                            $set('stock_status', StockStatus::forQuantity((int) $state));
                                        }
                                    })
                                    ->helperText('Only admins see this number. Availability updates from it: 0 is "Out of stock", 1-'.StockStatus::LOW_STOCK_THRESHOLD.' is "Only a few left". Leave empty if you don\'t count stock.'),
                                Select::make('stock_status')
                                    ->label('Availability')
                                    ->options(StockStatus::class)
                                    ->default(StockStatus::InStock)
                                    ->required()
                                    ->native(false)
                                    ->helperText('Shown to customers.'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            // New products go to the end of the list, so the whole catalogue fits on one page.
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(50)
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->columns([
                ImageColumn::make('image_path')->label('Photo')->disk('public')->imageHeight(44)->square(),
                TextColumn::make('name')
                    ->searchable(['name', 'brand', 'model_number'])
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (Product $record): string => implode(' · ', array_filter([$record->category->name, ...$record->keySpecs()]))),
                TextColumn::make('price')
                    ->formatStateUsing(fn (Product $record): string => $record->formattedPrice())
                    ->placeholder('On request')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('stock_status')->label('Availability')->badge()->visibleFrom('md'),
                TextColumn::make('stock_quantity')
                    ->label('Qty')
                    ->numeric()
                    ->placeholder('—')
                    ->color(fn (Product $record): ?string => $record->stock_quantity !== null && $record->stock_quantity <= StockStatus::LOW_STOCK_THRESHOLD ? 'danger' : null)
                    ->tooltip('Units in stock (admins only)')
                    ->sortable()
                    ->visibleFrom('md'),
                ToggleColumn::make('is_featured')->label('Featured')->visibleFrom('md'),
                ToggleColumn::make('is_active')->label('Visible')->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('product_category_id')->label('Category')->relationship('category', 'name'),
                SelectFilter::make('stock_status')->label('Availability')->options(StockStatus::class),
                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('is_active')->label('Visible'),
            ])
            ->recordActions([
                Action::make('markOutOfStock')
                    ->label('Out of stock')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Product $record): string => "Mark {$record->name} out of stock?")
                    ->modalDescription('Customers will see "Out of stock" and the quantity is set to 0. The product stays on the website.')
                    ->modalSubmitActionLabel('Mark out of stock')
                    ->visible(fn (Product $record): bool => $record->isStocked() && $record->stock_status !== StockStatus::OutOfStock)
                    ->action(function (Product $record): void {
                        $record->markOutOfStock();
                        Notification::make()->success()->title("{$record->name} is now out of stock")->send();
                    }),
                Action::make('restock')
                    ->label('Back in stock')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->modalHeading(fn (Product $record): string => "{$record->name} is back in stock")
                    ->modalSubmitActionLabel('Save')
                    ->modalWidth(Width::Medium)
                    ->schema([
                        TextInput::make('quantity')
                            ->label('Quantity in stock')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(1000000)
                            ->suffix('units')
                            ->helperText('Only admins see this number. Leave empty if you don\'t count stock.'),
                    ])
                    ->visible(fn (Product $record): bool => $record->isStocked() && $record->stock_status === StockStatus::OutOfStock)
                    ->action(function (Product $record, array $data): void {
                        $record->restock(is_numeric($data['quantity'] ?? null) ? (int) $data['quantity'] : null);
                        Notification::make()->success()->title("{$record->name} is back in stock")->send();
                    }),
                ActionGroup::make([
                    Action::make('view')
                        ->label('View on website')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Product $record): string => route('products.show', $record), shouldOpenInNewTab: true)
                        ->visible(fn (Product $record): bool => $record->is_active),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markOutOfStock')
                        ->label('Mark out of stock')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('Customers will see "Out of stock" and the quantities are set to 0.')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            foreach ($records as $record) {
                                if ($record instanceof Product) {
                                    $record->markOutOfStock();
                                }
                            }
                        }),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No products yet')
            ->emptyStateDescription('Add your first product and it appears on the Products page straight away.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            // `:id` makes links built from a product use its id (the public site uses the slug).
            'edit' => EditProduct::route('/{record:id}/edit'),
        ];
    }
}
