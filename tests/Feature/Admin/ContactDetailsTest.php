<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\ContactDetails;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function setWhatsapp(string $number): void
    {
        Setting::query()->updateOrCreate(['key' => 'whatsapp_number'], ['value' => $number]);
    }

    public function test_admin_sees_the_current_contact_details(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/contact-details')->assertOk()->assertSee('WhatsApp number');

        Livewire::test(ContactDetails::class)
            ->assertSchemaStateSet([
                'contact_phone' => '',
                'whatsapp_number' => '',
                'whatsapp_message' => config('site.defaults.whatsapp_message'),
                'contact_email' => config('site.defaults.contact_email'),
            ]);
    }

    public function test_saving_only_a_whatsapp_number_is_not_blocked_by_the_dummy_phone_numbers(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ContactDetails::class)
            ->fillForm(['whatsapp_number' => '+977 9801234567'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://wa.me/9779801234567', app(SiteSettings::class)->whatsappUrl(''));
    }

    public function test_admin_can_change_phone_numbers_and_whatsapp(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ContactDetails::class)
            ->fillForm([
                'contact_phone' => '+977-1-4567890',
                'contact_mobile' => '',
                'whatsapp_number' => '980 123 4567',
                'whatsapp_message' => 'Namaste! I need ISO 9001.',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Contact details saved');

        $site = app(SiteSettings::class);
        $this->assertSame('+977-1-4567890', $site->string('contact_phone'));
        $this->assertSame('', $site->string('contact_mobile'));
        $this->assertSame('https://wa.me/9779801234567?text=Namaste%21%20I%20need%20ISO%209001.', $site->whatsappUrl());

        auth()->logout();

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('+977-1-4567890')
            ->assertDontSee(config('site.defaults.contact_mobile'))
            ->assertSee('WhatsApp us')
            ->assertSee('https://wa.me/9779801234567', false);
    }

    public function test_phone_numbers_must_look_like_phone_numbers(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ContactDetails::class)
            ->fillForm(['whatsapp_number' => 'call me', 'contact_phone' => '12'])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_number', 'contact_phone']);

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_customers_cannot_open_contact_details(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/contact-details')->assertForbidden();
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function whatsappNumbers(): array
    {
        return [
            'local mobile' => ['9801234567', 'https://wa.me/9779801234567'],
            'with country code and spaces' => ['+977 980-123-4567', 'https://wa.me/9779801234567'],
            'international 00 prefix' => ['00977 9801234567', 'https://wa.me/9779801234567'],
            'other country' => ['+91 98765 43210', 'https://wa.me/919876543210'],
            'too short' => ['12345', null],
            'empty' => ['', null],
        ];
    }

    #[DataProvider('whatsappNumbers')]
    public function test_whatsapp_numbers_become_chat_links(string $number, ?string $link): void
    {
        $this->setWhatsapp($number);

        $this->assertSame($link, app(SiteSettings::class)->whatsappUrl(''));
    }

    public function test_talk_to_an_expert_opens_whatsapp_when_a_number_is_set(): void
    {
        $this->setWhatsapp('9801234567');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://wa.me/9779801234567?text=', false)
            ->assertSee('Talk to an expert');
    }

    public function test_talk_to_an_expert_falls_back_to_the_contact_page_without_whatsapp(): void
    {
        $html = (string) $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringNotContainsString('wa.me', $html);
        $this->assertStringContainsString('href="'.route('contact').'" class="btn btn-secondary"', $html);
    }

    public function test_product_page_opens_whatsapp_about_that_product(): void
    {
        $product = Product::factory()->create(['name' => 'Samsung 55 QLED']);
        $this->setWhatsapp('9801234567');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('https://wa.me/9779801234567?text=Hello%2C%20I%20am%20interested%20in%20the%20Samsung%2055%20QLED', false)
            ->assertDontSee('data-dialog-open="expert"', false);
    }

    public function test_product_page_keeps_the_question_form_without_whatsapp(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('data-dialog-open="expert"', false)
            ->assertDontSee('wa.me', false);
    }
}
