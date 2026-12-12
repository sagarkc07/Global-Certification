<?php

namespace App\Filament\Resources\FestivalGreetings;

use App\Enums\FestivalTheme;
use App\Models\FestivalGreeting;
use App\Filament\Resources\FestivalGreetings\Pages\CreateFestivalGreeting;
use App\Filament\Resources\FestivalGreetings\Pages\EditFestivalGreeting;
use App\Filament\Resources\FestivalGreetings\Pages\ListFestivalGreetings;
use App\Filament\Support\WebsiteFields;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class FestivalGreetingResource extends Resource
{
    protected static ?string $model = FestivalGreeting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Festival greetings';

    protected static ?string $modelLabel = 'festival greeting';

    protected static ?string $recordTitleAttribute = 'name';

    public const STATES = [
        'live' => ['Showing now', 'success'],
        'scheduled' => ['Scheduled', 'info'],
        'ended' => ['Ended', 'gray'],
        'off' => ['Switched off', 'gray'],
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Festival')
                            ->description('A celebration card plays the animation. A photo shows only the picture you upload.')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Name (only staff see this)')
                                    ->required()
                                    ->maxLength(100)
                                    ->placeholder('Dashain 2083'),
                                Select::make('display')
                                    ->label('Popup')
                                    ->required()
                                    ->native(false)
                                    ->default('card')
                                    ->live()
                                    ->options([
                                        'card' => 'Celebration card',
                                        'image' => 'Photo',
                                    ]),
                                WebsiteFields::image('image_path', 'festival-greetings', 'Photo', 'Shown on its own, with no animation. Visitors close it with the cross or by tapping anywhere.')
                                    ->visible(fn (Get $get): bool => $get('display') === 'image')
                                    ->required(fn (Get $get): bool => $get('display') === 'image'),
                                Select::make('theme')
                                    ->label('Card design')
                                    ->required(fn (Get $get): bool => $get('display') !== 'image')
                                    ->visible(fn (Get $get): bool => $get('display') !== 'image')
                                    ->native(false)
                                    ->allowHtml()
                                    ->options(collect(FestivalTheme::cases())->mapWithKeys(fn (FestivalTheme $theme): array => [
                                        $theme->value => self::swatches($theme).'<span>'.e($theme->getLabel()).'</span>',
                                    ])->all())
                                    ->live()
                                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state, ?string $old) => self::fillSuggestedText($get, $set, $state, $old)),
                            ]),
                        Section::make('Greeting')
                            ->description('Shown on an illustrated festival card in the middle of the screen.')
                            ->visible(fn (Get $get): bool => $get('display') !== 'image')
                            ->schema([
                                TextInput::make('greeting_ne')
                                    ->label('Nepali greeting (card title)')
                                    ->required(fn (Get $get): bool => $get('display') !== 'image')
                                    ->maxLength(120)
                                    ->placeholder('बडा दशैं २०८३ को शुभकामना')
                                    ->helperText('With three or more words, the last word goes on its own line in a second colour.')
                                    ->extraInputAttributes(['lang' => 'ne']),
                                Textarea::make('message')
                                    ->label('Short line under the title')
                                    ->rows(2)
                                    ->maxLength(160)
                                    ->helperText('Optional. One short sentence.'),
                                TextInput::make('heading')
                                    ->label('English line (optional)')
                                    ->maxLength(150)
                                    ->placeholder('Happy Dashain')
                                    ->helperText('Shown small under the card. Leave empty for a Nepali-only greeting.'),
                            ]),
                        Section::make('Text link')
                            ->description('A plain text link under the message.')
                            ->visible(fn (Get $get): bool => $get('display') !== 'image')
                            ->columns(2)
                            ->schema([
                                TextInput::make('link_label')
                                    ->label('Link text')
                                    ->required(fn (Get $get): bool => $get('display') !== 'image')
                                    ->maxLength(60)
                                    ->default('Request ISO certification'),
                                WebsiteFields::link('link_url', 'Link address')
                                    ->placeholder('/request-certification')
                                    ->helperText('Leave empty for the ISO certification request page.'),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Schedule')
                            ->description('Nepal time. The greeting turns on and off by itself. If dates overlap, the one that started most recently is shown.')
                            ->schema([
                                DateTimePicker::make('starts_at')->label('Start showing')->required()->native(false)->seconds(false),
                                DateTimePicker::make('ends_at')->label('Stop showing')->required()->native(false)->seconds(false)->after('starts_at'),
                                WebsiteFields::visible('Switched on')
                                    ->helperText('Switch off to hide it straight away, even inside its dates.'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (FestivalGreeting $record): string => $record->isPhoto() ? 'Photo' : $record->greeting_ne),
                TextColumn::make('theme')
                    ->label('Theme')
                    ->html()
                    ->formatStateUsing(fn (FestivalTheme $state, FestivalGreeting $record): string => $record->isPhoto() ? 'Photo' : self::swatches($state))
                    ->visibleFrom('md'),
                TextColumn::make('state')
                    ->label('Status')
                    ->badge()
                    ->state(fn (FestivalGreeting $record): string => self::STATES[$record->state()][0])
                    ->color(fn (FestivalGreeting $record): string => self::STATES[$record->state()][1]),
                TextColumn::make('starts_at')
                    ->label('Dates')
                    ->sortable()
                    ->state(fn (FestivalGreeting $record): string => self::schedule($record))
                    ->visibleFrom('md'),
                ToggleColumn::make('is_active')->label('On')->visibleFrom('md'),
            ])
            ->recordActions([
                self::previewAction(),
                EditAction::make(),
                ActionGroup::make([
                    ReplicateAction::make()
                        ->label('Copy for another year')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->requiresConfirmation()
                        ->modalDescription('Makes a switched-off copy with the same wording and theme. Then set its new dates and switch it on.')
                        ->beforeReplicaSaved(function (FestivalGreeting $replica): void {
                            $replica->name = str($replica->name.' (copy)')->limit(100, '')->toString();
                            $replica->is_active = false;
                        })
                        ->successRedirectUrl(fn (FestivalGreeting $replica): string => self::getUrl('edit', ['record' => $replica])),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedSparkles)
            ->emptyStateHeading('No festival greetings')
            ->emptyStateDescription('Create one for the next festival. You can schedule it weeks in advance.');
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')
            ->label('Preview')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->url(fn (FestivalGreeting $record): string => route('home', ['preview_greeting' => $record->getKey()]))
            ->openUrlInNewTab();
    }

    public static function schedule(FestivalGreeting $greeting): string
    {
        $format = fn (CarbonInterface $date): string => $date->timezone(config('site.timezone'))->format('j M Y, g:i A');

        return $format($greeting->starts_at).' – '.$format($greeting->ends_at);
    }

    public static function swatches(FestivalTheme $theme): string
    {
        $dots = collect($theme->colors())
            ->take(5)
            ->map(fn (string $color): string => '<span style="width:14px;height:14px;border-radius:9999px;background:'.$color.';box-shadow:inset 0 0 0 1px rgb(0 0 0 / 0.14),0 0 0 2px #fff;margin-left:-3px"></span>')
            ->join('');

        return '<span style="display:inline-flex;align-items:center;gap:0;padding-left:3px;margin-right:8px;vertical-align:middle">'.$dots.'</span>';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        if (($data['display'] ?? 'card') === 'image') {
            $data['theme'] = is_string($data['theme'] ?? null) && $data['theme'] !== ''
                ? $data['theme']
                : FestivalTheme::Celebration->value;
            $data['greeting_ne'] = '';
            $data['heading'] = null;
            $data['message'] = null;
            $data['link_label'] = '';
            $data['link_url'] = null;

            return $data;
        }

        $data['display'] = 'card';
        $data['image_path'] = null;

        return $data;
    }

    private static function fillSuggestedText(Get $get, Set $set, ?string $state, ?string $old): void
    {
        $theme = FestivalTheme::tryFrom((string) $state);

        if ($theme === null) {
            return;
        }

        $start = $get('starts_at');
        $startsOn = is_string($start) && $start !== ''
            ? CarbonImmutable::parse($start, config('site.timezone'))
            : now(config('site.timezone'));
        $previous = FestivalTheme::tryFrom((string) $old)?->suggestedText($startsOn);

        foreach ($theme->suggestedText($startsOn) as $field => $text) {
            $current = (string) $get($field);

            if ($current === '' || $current === ($previous[$field] ?? null)) {
                $set($field, $text);
            }
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFestivalGreetings::route('/'),
            'create' => CreateFestivalGreeting::route('/create'),
            'edit' => EditFestivalGreeting::route('/{record}/edit'),
        ];
    }
}
