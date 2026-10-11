<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\SiteSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ContactDetails extends Page
{
    /**
     * Setting keys edited here. Saved values override the defaults in config/site.php.
     */
    public const FIELDS = [
        'contact_phone', 'contact_mobile', 'whatsapp_number', 'whatsapp_message',
        'contact_email', 'contact_address', 'office_hours',
    ];

    /** Digits with optional +, spaces, dashes and brackets, e.g. "+977 980-1234567". */
    private const PHONE_PATTERN = '/^\+?[0-9][0-9\s\-()]{6,22}$/';

    protected static ?string $slug = 'contact-details';

    protected static ?string $title = 'Contact details';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 8;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function getSubheading(): string
    {
        return 'Phone numbers, WhatsApp and office details shown across the website.';
    }

    public function mount(): void
    {
        $site = app(SiteSettings::class);

        // config/site.php ships dummy numbers such as "+977-1-4XXXXXX"; start those fields empty.
        $this->form->fill(array_combine(self::FIELDS, array_map(
            fn (string $key): string => str_contains($site->string($key), 'XXXX') ? '' : $site->string($key),
            self::FIELDS,
        )));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Phone and WhatsApp')
                    ->description('Leave a number empty to hide it on the website.')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('contact_phone')
                                ->label('Office phone')
                                ->tel()
                                ->regex(self::PHONE_PATTERN)
                                ->maxLength(30)
                                ->placeholder('+977-1-4XXXXXX'),
                            TextInput::make('contact_mobile')
                                ->label('Mobile')
                                ->tel()
                                ->regex(self::PHONE_PATTERN)
                                ->maxLength(30)
                                ->placeholder('+977-98XXXXXXXX'),
                        ]),
                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp number')
                            ->tel()
                            ->regex(self::PHONE_PATTERN)
                            ->maxLength(30)
                            ->placeholder('+977 98XXXXXXXX')
                            ->helperText('Every "Talk to an expert" button opens a WhatsApp chat with this number. Nepali mobiles work with or without +977. Leave empty to send visitors to the contact form instead.'),
                        Textarea::make('whatsapp_message')
                            ->label('First message')
                            ->rows(2)
                            ->maxLength(300)
                            ->helperText('Typed in for the visitor, who can change it before sending. On product pages the product name is used instead.'),
                    ]),
                Section::make('Email and office')
                    ->schema([
                        TextInput::make('contact_email')->label('Email')->email()->maxLength(150),
                        TextInput::make('contact_address')->label('Office address')->maxLength(200),
                        TextInput::make('office_hours')->label('Office hours')->maxLength(100)->placeholder('Sunday – Friday, 9:30 AM – 5:30 PM'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save changes')->submit('save')->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (self::FIELDS as $key) {
            $value = $data[$key] ?? '';

            Setting::query()->updateOrCreate(['key' => $key], ['value' => is_string($value) ? trim($value) : '']);
        }

        Notification::make()->success()->title('Contact details saved')->send();
    }
}
