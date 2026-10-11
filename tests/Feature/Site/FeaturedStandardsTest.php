<?php

namespace Tests\Feature\Site;

use App\Models\HeroSlide;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Support\StandardGuide;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeaturedStandardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private const MIGRATION = 'migrations/2026_10_09_100100_feature_iso_21001_and_iso_9001.php';

    public function test_seeder_puts_iso_21001_and_iso_9001_first_as_featured_standards(): void
    {
        $this->seed(SiteContentSeeder::class);

        $standards = IsoStandard::query()->visible()->get();

        $this->assertSame(['iso-21001', 'iso-9001'], $standards->take(2)->pluck('slug')->all());
        $this->assertSame(['iso-21001', 'iso-9001'], $standards->where('is_featured', true)->pluck('slug')->values()->all());
        $this->assertSame('ISO 21001:2018', $standards->first()?->code);
        $this->assertSame('21001', $standards->first()?->sealNumber());
    }

    public function test_slider_opens_with_iso_21001_and_a_school_photo(): void
    {
        $this->seed(SiteContentSeeder::class);

        $slide = HeroSlide::query()->visible()->firstOrFail();

        $this->assertSame('ISO 21001 for schools and colleges', $slide->title);
        $this->assertSame('hero-slides/iso-21001-school.jpg', $slide->image_path);
        $this->assertTrue($slide->image_on_right);
        Storage::disk('public')->assertExists('hero-slides/iso-21001-school.jpg');

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['<h2>', 'ISO 21001 certification', 'ISO 21001 for schools and colleges', '</h2>'], false)
            ->assertSee('storage/hero-slides/iso-21001-school.jpg', false)
            ->assertSee(e(route('iso-requests.create', ['standard' => 'iso-21001'])), false)
            ->assertSee(route('iso.show', ['standard' => 'iso-21001']), false);
    }

    public function test_home_page_features_iso_21001_and_iso_9001_and_only_mentions_the_others(): void
    {
        $this->seed(SiteContentSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([
                'Educational Organizations Management System',
                'About ISO 21001',
                'Quality Management System',
                'About ISO 9001',
                'We also certify',
                'ISO 14001',
                'ISO 45001',
                'ISO/IEC 27001',
                'ISO 22000',
            ])
            ->assertDontSee('Reduce your environmental impact and meet legal obligations with confidence.');
    }

    public function test_iso_page_shows_featured_standards_in_full_and_the_others_briefly(): void
    {
        $this->seed(SiteContentSeeder::class);

        $this->get(route('iso.index'))
            ->assertOk()
            ->assertSee('ISO 21001 certification for schools and colleges', false)
            ->assertSeeInOrder([
                'Educational Organizations Management System',
                'Learner-focused teaching and assessment',
                'Quality Management System',
                'Win tenders that require ISO 9001',
                'Other ISO standards we certify',
                'ISO 14001',
                'ISO 22000',
            ])
            ->assertSee('id="iso-14001"', false)
            ->assertDontSee('Lower energy and waste costs');
    }

    public function test_without_featured_standards_every_standard_is_shown_in_full(): void
    {
        $quality = IsoStandard::factory()->create(['name' => 'Quality Things', 'benefits' => ['Benefit of quality']]);
        $safety = IsoStandard::factory()->create(['name' => 'Safety Things', 'benefits' => ['Benefit of safety']]);

        $this->get(route('iso.index'))
            ->assertOk()
            ->assertSee([$quality->name, 'Benefit of quality', $safety->name, 'Benefit of safety'])
            ->assertDontSee('Other ISO standards we certify');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee([$quality->short_description, $safety->short_description])
            ->assertDontSee('We also certify');
    }

    public function test_iso_21001_page_answers_questions_for_schools(): void
    {
        $this->seed(SiteContentSeeder::class);
        $standard = IsoStandard::query()->where('slug', 'iso-21001')->firstOrFail();

        $this->assertContains('Montessori and pre-primary schools', StandardGuide::for($standard)['audience']);

        $this->get(route('iso.show', $standard))
            ->assertOk()
            ->assertSee('ISO 21001 certification in Nepal')
            ->assertSee('What is the difference between ISO 21001 and ISO 9001?')
            ->assertSee(asset('images/site/iso-21001.jpg'), false);
    }

    public function test_migration_adds_iso_21001_and_its_slide_to_an_existing_site_and_can_be_undone(): void
    {
        $this->seed(SiteContentSeeder::class);
        $migration = require database_path(self::MIGRATION);

        // Back to how a site looked before ISO 21001 was added.
        $migration->down();
        $this->assertFalse(IsoStandard::query()->where('slug', 'iso-21001')->exists());
        $this->assertSame(['iso-9001', 'iso-14001'], IsoStandard::query()->visible()->limit(2)->pluck('slug')->all());
        $this->assertSame(0, IsoStandard::query()->where('is_featured', true)->count());
        $this->assertSame('Certification that opens doors', HeroSlide::query()->visible()->firstOrFail()->title);
        $this->assertSame(
            'ISO 9001, 14001, 45001, 27001 and 22000 audits for businesses, schools, hospitals and institutions, with a fixed fee and one contact person.',
            HeroSlide::query()->visible()->firstOrFail()->subtitle,
        );
        Storage::disk('public')->assertMissing('hero-slides/iso-21001-school.jpg');

        $migration->up();
        $migration->up();

        $this->assertSame(['iso-21001', 'iso-9001', 'iso-14001'], IsoStandard::query()->visible()->limit(3)->pluck('slug')->all());
        $this->assertSame(['iso-21001', 'iso-9001'], IsoStandard::query()->where('is_featured', true)->orderBy('sort_order')->pluck('slug')->all());
        $this->assertSame(
            ['ISO 21001 for schools and colleges', 'Certification that opens doors', 'ISO 9001 for your business', 'Software built around your business'],
            HeroSlide::query()->visible()->pluck('title')->all(),
        );
        $this->assertSame(
            'ISO 21001 for schools and colleges, ISO 9001 for every organisation, and ISO 14001, 45001, 27001 and 22000 audits, with a fixed fee and one contact person.',
            HeroSlide::query()->where('title', 'Certification that opens doors')->value('subtitle'),
        );
        Storage::disk('public')->assertExists('hero-slides/iso-21001-school.jpg');
    }

    public function test_migration_leaves_a_fresh_site_to_the_seeder(): void
    {
        $migration = require database_path(self::MIGRATION);
        $migration->up();

        $this->assertSame(0, IsoStandard::query()->count());
        $this->assertSame(0, HeroSlide::query()->count());
    }

    public function test_iso_9001_slide_title_is_switched_to_english_unless_staff_changed_it(): void
    {
        $nepali = HeroSlide::factory()->create(['title' => 'ISO 9001 तपाईंको व्यवसायको लागि']);
        $edited = HeroSlide::factory()->create(['title' => 'ISO 9001 for hotels']);

        $migration = require database_path('migrations/2026_10_11_100000_use_english_title_for_iso_9001_slide.php');
        $migration->up();

        $this->assertSame('ISO 9001 for your business', $nepali->refresh()->title);
        $this->assertSame('ISO 9001 for hotels', $edited->refresh()->title);

        $migration->down();

        $this->assertSame('ISO 9001 तपाईंको व्यवसायको लागि', $nepali->refresh()->title);
    }

    public function test_undoing_the_migration_keeps_iso_21001_when_requests_use_it(): void
    {
        $this->seed(SiteContentSeeder::class);
        $standard = IsoStandard::query()->where('slug', 'iso-21001')->firstOrFail();
        $request = IsoRequest::query()->create(['company_name' => 'Lumbini School', 'contact_name' => 'Principal', 'email' => 'principal@example.com', 'phone' => '9800000000', 'iso_standard_id' => $standard->id]);

        $migration = require database_path(self::MIGRATION);
        $migration->down();

        $this->assertFalse($standard->refresh()->is_active);
        $this->assertSame($standard->id, $request->refresh()->iso_standard_id);
    }
}
