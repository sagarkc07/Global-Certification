<?php

namespace Tests\Feature;

use App\Enums\FestivalTheme;
use App\Filament\Resources\FestivalGreetings\Pages\CreateFestivalGreeting;
use App\Filament\Resources\FestivalGreetings\Pages\EditFestivalGreeting;
use App\Filament\Resources\FestivalGreetings\Pages\ListFestivalGreetings;
use App\Models\FestivalGreeting;
use App\Models\User;
use App\Support\NepaliDate;
use Carbon\CarbonImmutable;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\ReplicateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FestivalGreetingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_live_greeting_is_shown_on_every_page_with_its_theme_and_link(): void
    {
        $greeting = FestivalGreeting::factory()->theme(FestivalTheme::Tihar)->create();

        foreach ([route('home'), route('products.index'), route('contact')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-festive="'.$greeting->sessionKey().'"', false)
                ->assertSee('data-festive-colors="'.implode(',', FestivalTheme::Tihar->colors()).'"', false)
                ->assertSee('शुभ दीपावली')
                ->assertSee('दीपावलीको पावन अवसरमा हार्दिक मंगलमय शुभकामना')
                ->assertDontSee('festive-heading', false)
                ->assertSee('href="'.route('iso-requests.create').'"', false)
                ->assertSee('Request ISO certification')
                ->assertDontSee('data-festive-preview', false);
        }
    }

    public function test_the_card_title_puts_the_last_word_on_its_own_line_and_an_english_line_is_optional(): void
    {
        $greeting = FestivalGreeting::factory()->create(['greeting_ne' => 'बडा दशैं २०८३ को शुभकामना']);

        $this->assertSame(['बडा दशैं २०८३ को', 'शुभकामना'], $greeting->titleLines());
        $this->assertSame(['शुभ दीपावली', null], (new FestivalGreeting(['greeting_ne' => ' शुभ  दीपावली ']))->titleLines());

        $this->get(route('home'))
            ->assertSeeInOrder(['<span class="festive-title-line">बडा दशैं २०८३ को</span>', '<span class="festive-title-line festive-title-line--second">शुभकामना</span>'], false)
            ->assertDontSee('festive-heading', false);

        $greeting->update(['heading' => 'Happy Dashain']);

        $this->get(route('home'))->assertSee('<p class="festive-heading">Happy Dashain</p>', false);
    }

    public function test_suggested_wording_is_nepali_with_the_bikram_sambat_year(): void
    {
        $dashain = FestivalTheme::Dashain->suggestedText(CarbonImmutable::parse('2026-10-11 06:00', 'Asia/Kathmandu'));
        $this->assertSame('बडा दशैं २०८३ को शुभकामना', $dashain['greeting_ne']);
        $this->assertArrayNotHasKey('heading', $dashain);

        $newYear = FestivalTheme::NepaliNewYear->suggestedText(CarbonImmutable::parse('2027-04-12 06:00', 'Asia/Kathmandu'));
        $this->assertSame('नयाँ वर्ष २०८४ को शुभकामना', $newYear['greeting_ne']);

        $this->assertSame(2083, NepaliDate::year(CarbonImmutable::parse('2027-03-21')));
        $this->assertSame(2084, NepaliDate::year(CarbonImmutable::parse('2027-04-14')));
        $this->assertSame('२०८३', NepaliDate::digits(2083));
    }

    public function test_every_theme_shows_its_own_animated_illustration_and_falling_particles(): void
    {
        $greeting = FestivalGreeting::factory()->create();

        foreach (FestivalTheme::cases() as $theme) {
            $greeting->update(['theme' => $theme]);

            $response = $this->get(route('home'))
                ->assertOk()
                ->assertSee('class="festive-card festive-card--'.$theme->value.'"', false)
                ->assertSee('festive-scene--'.$theme->value.'"', false)
                ->assertSee('data-festive-particles="'.$theme->particles().'"', false);

            $this->assertSame(1, substr_count($response->getContent() ?: '', 'class="festive-scene '), $theme->value);
        }

        $this->assertSame('petals', FestivalTheme::Teej->particles());
        $this->assertSame('powder', FestivalTheme::Holi->particles());
        $this->assertSame('confetti', FestivalTheme::Dashain->particles());
    }

    public function test_sample_greetings_switch_to_nepali_wording_but_staff_wording_is_kept(): void
    {
        $old = ['greeting_ne' => 'विजया दशमीको हार्दिक शुभकामना', 'heading' => 'Happy Dashain', 'message' => 'May this Dashain bring you and your family health. Warm wishes from all of us at Global Certification.'];
        $sample = FestivalGreeting::factory()->create([...$old, 'starts_at' => CarbonImmutable::parse('2026-10-11 06:00', 'Asia/Kathmandu')]);
        $edited = FestivalGreeting::factory()->theme(FestivalTheme::Tihar)->create(['greeting_ne' => 'शुभ दीपावली', 'heading' => 'Happy Deepawali from our team', 'message' => 'Our office is closed for Tihar.']);

        $migration = require database_path('migrations/2026_10_08_100100_use_nepali_wording_for_sample_festival_greetings.php');
        $migration->up();

        $sample->refresh();
        $this->assertSame('बडा दशैं २०८३ को शुभकामना', $sample->greeting_ne);
        $this->assertNull($sample->heading);
        $this->assertNull($sample->message);

        $edited->refresh();
        $this->assertSame('Happy Deepawali from our team', $edited->heading);
        $this->assertSame('Our office is closed for Tihar.', $edited->message);

        $migration->down();
        $this->assertSame(['विजया दशमीको हार्दिक शुभकामना', 'Happy Dashain'], [$sample->refresh()->greeting_ne, $sample->heading]);
    }

    public function test_nothing_is_shown_without_a_live_greeting(): void
    {
        FestivalGreeting::factory()->inactive()->create(['name' => 'Off']);
        FestivalGreeting::factory()->create(['name' => 'Later', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(3)]);
        FestivalGreeting::factory()->create(['name' => 'Over', 'starts_at' => now()->subDays(3), 'ends_at' => now()->subMinute()]);

        $this->get(route('home'))->assertOk()->assertDontSee('data-festive', false);

        $this->assertSame(
            ['off', 'scheduled', 'ended'],
            FestivalGreeting::query()->orderBy('id')->get()->map->state()->all(),
        );
    }

    public function test_when_dates_overlap_the_most_recently_started_greeting_wins(): void
    {
        FestivalGreeting::factory()->theme(FestivalTheme::Dashain)->create(['starts_at' => now()->subDays(5)]);
        FestivalGreeting::factory()->theme(FestivalTheme::Tihar)->create(['starts_at' => now()->subDay()]);

        $this->get(route('home'))->assertSee('शुभ दीपावली')->assertDontSee('बडा दशैं');
    }

    public function test_a_custom_link_is_used_and_unsafe_links_fall_back_to_the_iso_request_page(): void
    {
        $greeting = FestivalGreeting::factory()->make(['link_url' => '/products']);
        $this->assertSame('/products', $greeting->linkUrl());

        $greeting->link_url = 'javascript:alert(1)';
        $this->assertSame(route('iso-requests.create'), $greeting->linkUrl());
    }

    public function test_staff_can_preview_any_greeting_but_visitors_cannot(): void
    {
        $greeting = FestivalGreeting::factory()->inactive()->theme(FestivalTheme::Holi)->create();
        $url = route('home', ['preview_greeting' => $greeting->id]);

        $this->get($url)->assertOk()->assertDontSee('data-festive', false);
        $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertDontSee('data-festive', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get($url)
            ->assertOk()
            ->assertSee('data-festive-preview', false)
            ->assertSee('होलीको');
    }

    public function test_admin_can_create_a_greeting_and_picking_a_theme_suggests_wording(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateFestivalGreeting::class)
            ->fillForm(['starts_at' => '2027-04-13 06:00:00'])
            ->fillForm(['theme' => FestivalTheme::NepaliNewYear->value])
            ->assertSchemaStateSet([
                'greeting_ne' => 'नयाँ वर्ष २०८४ को शुभकामना',
                'message' => 'नयाँ वर्षले सबैमा सुख, शान्ति र समृद्धि ल्याओस्',
                'heading' => null,
                'link_label' => 'Request ISO certification',
            ])
            ->fillForm(['message' => 'हाम्रो कार्यालय बैशाख १ गते बन्द रहनेछ'])
            ->fillForm(['theme' => FestivalTheme::Celebration->value])
            ->assertSchemaStateSet([
                'greeting_ne' => 'हार्दिक शुभकामना',
                'message' => 'हाम्रो कार्यालय बैशाख १ गते बन्द रहनेछ',
            ])
            ->fillForm([
                'name' => 'New Year 2084',
                'ends_at' => '2027-04-16 00:00:00',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $greeting = FestivalGreeting::query()->where('name', 'New Year 2084')->firstOrFail();

        $this->assertSame(FestivalTheme::Celebration, $greeting->theme);
        $this->assertSame('हाम्रो कार्यालय बैशाख १ गते बन्द रहनेछ', $greeting->message);
        $this->assertNull($greeting->heading);
        $this->assertSame('2027-04-13 00:15:00', $greeting->starts_at->utc()->format('Y-m-d H:i:s'));

        Livewire::test(ListFestivalGreetings::class)->assertCanSeeTableRecords([$greeting]);
    }

    public function test_greetings_need_dates_in_the_right_order_and_a_safe_link(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateFestivalGreeting::class)
            ->fillForm([
                'name' => 'Holi',
                'theme' => FestivalTheme::Holi->value,
                'link_url' => 'javascript:alert(1)',
                'starts_at' => '2027-03-22 06:00:00',
                'ends_at' => '2027-03-20 06:00:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['link_url', 'ends_at']);

        Livewire::test(CreateFestivalGreeting::class)
            ->fillForm(['name' => '', 'theme' => null, 'greeting_ne' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'theme' => 'required', 'greeting_ne' => 'required', 'starts_at' => 'required', 'ends_at' => 'required'])
            ->assertHasNoFormErrors(['heading', 'message']);

        $this->assertSame(0, FestivalGreeting::query()->count());
    }

    public function test_editing_a_greeting_shows_it_again_in_the_same_session(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $greeting = FestivalGreeting::factory()->create(['updated_at' => now()->subHour()]);
        $oldKey = $greeting->sessionKey();

        Livewire::test(EditFestivalGreeting::class, ['record' => $greeting->getKey()])
            ->assertActionVisible('preview')
            ->fillForm(['message' => 'Our office is closed from 10 to 16 October.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotSame($oldKey, $greeting->refresh()->sessionKey());
    }

    public function test_admin_can_switch_off_copy_and_delete_greetings(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $greeting = FestivalGreeting::factory()->create(['name' => 'Dashain 2083']);

        Livewire::test(ListFestivalGreetings::class)
            ->call('updateTableColumnState', 'is_active', (string) $greeting->getKey(), false)
            ->callAction(TestAction::make(ReplicateAction::class)->table($greeting));

        $this->assertFalse($greeting->refresh()->is_active);

        $copy = FestivalGreeting::query()->where('name', 'Dashain 2083 (copy)')->firstOrFail();
        $this->assertFalse($copy->is_active);
        $this->assertSame($greeting->greeting_ne, $copy->greeting_ne);

        Livewire::test(EditFestivalGreeting::class, ['record' => $copy->getKey()])->callAction('delete');

        $this->assertModelMissing($copy);
    }

    public function test_customers_cannot_manage_greetings(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/festival-greetings')->assertForbidden();
    }

    public function test_a_photo_popup_shows_only_the_uploaded_picture_and_a_close_button(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('dashain.jpg', 800, 1000)->store('festival-greetings', 'public');
        $greeting = FestivalGreeting::factory()->create([
            'name' => 'Dashain poster',
            'display' => 'image',
            'image_path' => $path,
            'greeting_ne' => '',
            'link_label' => '',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-festive-image', false)
            ->assertSee('class="festive-photo"', false)
            ->assertSee('aria-label="Close"', false)
            ->assertSee('Tap anywhere to continue')
            ->assertSee(Storage::disk('public')->url($path), false)
            ->assertDontSee('festive-card', false)
            ->assertDontSee('data-festive-colors', false);

        $greeting->update(['image_path' => 'festival-greetings/missing.jpg']);

        $this->get(route('home'))->assertOk()->assertDontSee('data-festive', false);
    }

    public function test_admin_can_add_a_photo_popup_from_a_file_on_their_computer(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateFestivalGreeting::class)
            ->fillForm([
                'name' => 'Tihar poster',
                'display' => 'image',
                'greeting_ne' => '',
                'theme' => null,
                'starts_at' => '2026-11-05 06:00:00',
                'ends_at' => '2026-11-12 00:00:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path' => 'required'])
            ->assertHasNoFormErrors(['greeting_ne', 'theme', 'link_label']);

        Livewire::test(CreateFestivalGreeting::class)
            ->fillForm([
                'name' => 'Tihar poster',
                'display' => 'image',
                'image_path' => UploadedFile::fake()->image('tihar.jpg', 900, 1200),
                'starts_at' => '2026-11-05 06:00:00',
                'ends_at' => '2026-11-12 00:00:00',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $greeting = FestivalGreeting::query()->where('name', 'Tihar poster')->firstOrFail();
        $this->assertTrue($greeting->isPhoto());
        $this->assertNotNull($greeting->imageUrl());
        $this->assertSame('', $greeting->greeting_ne);
        Storage::disk('public')->assertExists($greeting->image_path);
    }

    public function test_seeder_prepares_greetings_for_the_main_festivals_once(): void
    {
        Storage::fake('public');

        $this->seed(SiteContentSeeder::class);

        $themes = FestivalGreeting::query()->pluck('theme')->map->value->sort()->values()->all();
        $this->assertSame(['christmas-new-year', 'dashain', 'holi', 'nepali-new-year', 'teej', 'tihar'], $themes);
        $this->assertSame(
            '2026-10-11 00:15:00',
            FestivalGreeting::query()->where('theme', FestivalTheme::Dashain)->value('starts_at')?->utc()->format('Y-m-d H:i:s'),
        );
        $this->assertSame('बडा दशैं २०८३ को शुभकामना', FestivalGreeting::query()->where('theme', FestivalTheme::Dashain)->value('greeting_ne'));
        $this->assertSame('नयाँ वर्ष २०८४ को शुभकामना', FestivalGreeting::query()->where('theme', FestivalTheme::NepaliNewYear)->value('greeting_ne'));

        FestivalGreeting::query()->where('theme', FestivalTheme::Holi)->delete();
        $this->seed(SiteContentSeeder::class);

        $this->assertSame(5, FestivalGreeting::query()->count(), 'Greetings deleted in admin must not come back.');
    }
}
