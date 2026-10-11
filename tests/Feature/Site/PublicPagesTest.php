<?php

namespace Tests\Feature\Site;

use App\Enums\FeatureGroup;
use App\Models\Accreditation;
use App\Models\Client;
use App\Models\Feature;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\IsoStandard;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\TeamMember;
use App\Support\SiteSettings;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['home', '<title>ISO Certification in Nepal |'],
            'iso' => ['iso.index', '<title>ISO Certification in Nepal: Standards, Process &amp; Cost |'],
            'products' => ['products.index', 'Products &amp; services |'],
            'clients' => ['clients.index', 'Our Clients |'],
            'team' => ['team.index', 'About Us |'],
            'contact' => ['contact', 'Contact Us |'],
            'iso request' => ['iso-requests.create', 'Request ISO Certification |'],
        ];
    }

    #[DataProvider('pages')]
    public function test_public_pages_render(string $route, string $expected): void
    {
        $this->get(route($route))
            ->assertOk()
            ->assertSee($expected, false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertDontSee('noindex', false);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function routes(): array
    {
        return array_map(fn (array $page): array => [$page[0]], self::pages());
    }

    #[DataProvider('routes')]
    public function test_public_pages_render_without_any_content(string $route): void
    {
        IsoStandard::query()->delete();
        Product::query()->delete();
        ProductCategory::query()->delete();
        Client::query()->delete();
        HeroSlide::query()->delete();
        Service::query()->delete();
        Feature::query()->delete();
        GalleryImage::query()->delete();
        TeamMember::query()->delete();

        $this->get(route($route))->assertOk();
    }

    public function test_home_page_falls_back_to_settings_hero_without_slides(): void
    {
        HeroSlide::query()->delete();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(app(SiteSettings::class)->string('hero_title'))
            ->assertSee(route('iso-requests.create'), false)
            ->assertDontSee('Show slide 1');
    }

    public function test_home_page_renders_admin_managed_sections(): void
    {
        $slide = HeroSlide::query()->visible()->firstOrFail();
        $hiddenSlide = HeroSlide::factory()->inactive()->create(['title' => 'Hidden slide headline']);
        $service = Service::query()->visible()->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($slide->title)
            ->assertDontSee($hiddenSlide->title)
            ->assertSee('data-slide-next', false)
            ->assertSee($service->title)
            ->assertSee('Software development')
            ->assertDontSee('Certification that stands up to scrutiny');
    }

    public function test_hero_has_three_iso_slides_and_one_software_slide(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['ISO 21001 for schools and colleges', 'Certification that opens doors', 'ISO 9001 for your business', 'Software built around your business'])
            ->assertSee(e(route('iso-requests.create', ['standard' => 'iso-9001'])), false)
            ->assertSee('storage/hero-slides/certificate-stamp.jpg', false)
            ->assertDontSee('A website that brings you customers');
    }

    public function test_hero_slide_can_put_its_photo_on_the_right_half(): void
    {
        HeroSlide::query()->delete();
        Storage::disk('public')->put('hero-slides/right.jpg', 'image');
        Storage::disk('public')->put('hero-slides/full.jpg', 'image');
        HeroSlide::factory()->create(['title' => 'Photo on the right', 'image_path' => 'hero-slides/right.jpg', 'image_on_right' => true]);

        $this->get(route('home'))->assertOk()->assertSee('lg:w-[62%]', false)->assertSee('lg:bg-navy-950', false);

        HeroSlide::query()->delete();
        HeroSlide::factory()->create(['title' => 'Full photo', 'image_path' => 'hero-slides/full.jpg']);

        $this->get(route('home'))->assertOk()->assertDontSee('lg:w-[62%]', false)->assertSee('object-[center_18%]', false);
    }

    public function test_iso_pages_show_our_certification_stamp_and_never_the_iso_logo(): void
    {
        $standard = IsoStandard::query()->where('slug', 'iso-9001')->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('CERTIFIED');
        $this->get(route('iso.index'))->assertOk()->assertSee('CERTIFIED')->assertSee('KATHMANDU · NEPAL');
        $this->get(route('iso.show', $standard))
            ->assertOk()
            ->assertSee('aria-label="'.e(app(SiteSettings::class)->string('company_name')).': ISO 9001 certified, Kathmandu · Nepal"', false);
    }

    public function test_pages_carry_nepali_touches_in_english(): void
    {
        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('class="dhaka-band"', false)
            ->assertSee('Nepal’s trusted certification partner')
            ->assertSee('Get in touch')
            ->assertDontSee('<p lang="ne"', false)
            ->assertDontSee('नेपालको भरपर्दो प्रमाणीकरण साझेदार')
            ->assertDontSee('नमस्ते');
    }

    public function test_nav_has_a_home_link(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('href="'.route('home').'" class="nav-link"', false)
            ->assertSee('>Home</a>', false);
    }

    public function test_header_footer_and_login_show_the_company_logo(): void
    {
        $this->assertFileExists(public_path('images/logo.png'));
        $this->assertFileExists(public_path('images/logo-sm.png'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset('images/logo-sm.png'), false)
            ->assertSee('"logo":"'.asset('images/logo.png').'"', false);

        $this->get(route('login'))->assertOk()->assertSee(asset('images/logo-sm.png'), false);
    }

    public function test_home_page_no_longer_shows_the_software_and_websites_section(): void
    {
        $feature = Feature::query()->where('group', FeatureGroup::Software)->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Software and websites that make work easier')
            ->assertDontSee($feature->title);
    }

    public function test_home_and_clients_pages_show_the_gallery(): void
    {
        GalleryImage::query()->delete();
        Storage::disk('public')->put('gallery/audit.jpg', 'image');
        Storage::disk('public')->put('gallery/hidden.jpg', 'image');
        $photo = GalleryImage::factory()->create(['title' => 'Audit day at a Pokhara dairy', 'image_path' => 'gallery/audit.jpg']);
        $hidden = GalleryImage::factory()->inactive()->create(['title' => 'Old office photo', 'image_path' => 'gallery/hidden.jpg']);

        foreach (['home', 'clients.index'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('Gallery')
                ->assertSee('data-gallery3d', false)
                ->assertSee('storage/gallery/audit.jpg', false)
                ->assertSee('alt="'.$photo->title.'"', false)
                ->assertDontSee($hidden->title)
                ->assertDontSee('storage/gallery/hidden.jpg', false);
        }
    }

    public function test_gallery_cards_keep_each_photo_shape_so_nothing_is_cropped(): void
    {
        GalleryImage::query()->delete();
        UploadedFile::fake()->image('wide.jpg', 300, 200)->storeAs('gallery', 'wide.jpg', 'public');
        UploadedFile::fake()->image('tall.jpg', 150, 200)->storeAs('gallery', 'tall.jpg', 'public');
        Storage::disk('public')->put('gallery/broken.jpg', 'jpg');
        GalleryImage::factory()->create(['image_path' => 'gallery/wide.jpg']);
        GalleryImage::factory()->create(['image_path' => 'gallery/tall.jpg']);
        GalleryImage::factory()->create(['image_path' => 'gallery/broken.jpg']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('style="aspect-ratio: 300 / 200"', false)
            ->assertSee('width="150" height="200"', false)
            ->assertSee('style="aspect-ratio: 800 / 600"', false);
    }

    public function test_gallery_section_is_skipped_without_photos(): void
    {
        GalleryImage::query()->delete();

        foreach (['home', 'clients.index'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertDontSee('data-gallery3d', false);
        }
    }

    public function test_home_page_never_renders_unsafe_slide_links(): void
    {
        HeroSlide::factory()->create([
            'title' => 'Tampered slide',
            'primary_label' => 'Click me',
            'primary_url' => 'javascript:alert(1)',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Tampered slide')
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('Click me');
    }

    public function test_home_page_only_shows_clients_marked_for_the_home_page(): void
    {
        $hidden = Client::factory()->hiddenFromHome()->create(['name' => 'Quiet Traders Pvt. Ltd.']);

        $this->get(route('home'))->assertOk()->assertDontSee($hidden->name);
        $this->get(route('clients.index'))->assertOk()->assertSee($hidden->name);
    }

    public function test_clients_without_a_logo_get_a_monogram_and_their_name(): void
    {
        $client = Client::factory()->create(['name' => 'Pokhara Dairy Udhyog']);

        $this->assertNull($client->logo_path);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('aria-label="'.$client->name.'"', false)
            ->assertSee('>'.$client->initials().'</span>', false)
            ->assertSee($client->name);
    }

    public function test_home_page_shows_standards_experts_and_clients(): void
    {
        $standard = IsoStandard::query()->visible()->firstOrFail();
        $featured = Product::query()->visible()->where('is_featured', true)->whereNull('screen_size')->firstOrFail();
        $client = Client::query()->visible()->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($standard->name)
            ->assertDontSee('Popular packages')
            ->assertDontSee(route('products.show', $featured), false)
            ->assertSee($client->name)
            ->assertSee('Trusted by organisations across Nepal')
            ->assertSee('images/site/iso-certificate-document.jpg', false)
            ->assertDontSee('ERP &amp; inventory', false)
            ->assertDontSee('Six clear steps to certification')
            ->assertDontSee('What our clients say');
    }

    public function test_every_expert_slide_uses_the_same_layout_and_quotes_stay_on_the_about_page(): void
    {
        TeamMember::query()->delete();
        $withQuote = TeamMember::factory()->create(['bio' => 'Audits quality systems.', 'message' => 'Audits help you improve.']);
        $withoutQuote = TeamMember::factory()->create(['bio' => 'Trains teachers.', 'message' => null]);
        $quoteOnly = TeamMember::factory()->create(['bio' => null, 'message' => 'We build lasting systems.']);

        $home = $this->get(route('home'))->assertOk()
            ->assertSee($withQuote->bio)
            ->assertSee($withoutQuote->bio)
            ->assertSee($quoteOnly->message)
            ->assertDontSee($withQuote->message);
        $this->assertSame(3, substr_count((string) $home->getContent(), 'class="col-span-2 sm:col-span-1 sm:col-start-2" data-slide-copy'));

        $this->get(route('team.index'))->assertOk()->assertSee($withQuote->message);
    }

    public function test_home_page_shows_experts_with_photo_position_and_description(): void
    {
        Storage::disk('public')->put('team/sita.jpg', 'image');
        $expert = TeamMember::factory()->create([
            'name' => 'Pema Lama',
            'role' => 'Senior Auditor',
            'bio' => 'Audits food safety systems for dairies and exporters.',
            'message' => 'We look at how your kitchen really works, not just the paperwork.',
            'photo_path' => 'team/sita.jpg',
        ]);
        $notOnHome = TeamMember::factory()->hiddenFromHome()->create(['name' => 'Office Only Person']);
        $hidden = TeamMember::factory()->inactive()->create(['name' => 'Former Colleague']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Our experts')
            ->assertSee('data-carousel', false)
            ->assertSee($expert->name)
            ->assertSee($expert->role)
            ->assertSee($expert->bio)
            ->assertSee('storage/team/sita.jpg', false)
            ->assertSee('Show expert 1')
            ->assertDontSee($notOnHome->name)
            ->assertDontSee($hidden->name);
    }

    public function test_home_page_skips_experts_section_without_experts(): void
    {
        TeamMember::query()->update(['show_on_home' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Our experts')
            ->assertDontSee('Show expert 1');
    }

    public function test_about_page_shows_every_visible_team_member(): void
    {
        $member = TeamMember::factory()->hiddenFromHome()->create(['name' => 'Office Only Person', 'bio' => 'Keeps our audit schedule on track.']);
        $hidden = TeamMember::factory()->inactive()->create(['name' => 'Former Colleague']);

        $this->get(route('team.index'))
            ->assertOk()
            ->assertSee($member->name)
            ->assertSee($member->bio)
            ->assertDontSee($hidden->name);
    }

    public function test_home_page_service_links_lead_to_information_pages(): void
    {
        $standard = IsoStandard::query()->where('slug', 'iso-9001')->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Explore more')
            ->assertSee(route('iso.index'), false)
            ->assertSee(route('iso.show', $standard), false)
            ->assertSee(e(route('products.index', ['category' => 'website-packages'])), false);
    }

    public function test_home_page_lists_sectors_and_leaves_out_smart_tvs(): void
    {
        $tv = Product::query()->visible()->where('is_featured', true)->whereNotNull('screen_size')->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Who we work with')
            ->assertSee('Schools')
            ->assertSee('Hospitals &amp; clinics', false)
            ->assertSee('IT companies')
            ->assertSee('Consultancies')
            ->assertDontSee($tv->name)
            ->assertDontSee('Browse all smart TVs')
            ->assertDontSee('Brilliant screens, delivered and installed');
    }

    public function test_header_no_longer_shows_the_phone_number(): void
    {
        $phone = app(SiteSettings::class)->string('contact_phone');

        $html = (string) $this->get(route('contact'))->assertOk()->getContent();
        $header = str($html)->after('<header')->before('</header>')->toString();

        $this->assertStringNotContainsString($phone, $header);
        $this->assertStringNotContainsString('tel:', $header);
    }

    public function test_each_standard_has_its_own_search_friendly_page(): void
    {
        $standard = IsoStandard::query()->where('slug', 'iso-9001')->firstOrFail();
        $other = IsoStandard::query()->where('slug', 'iso-14001')->firstOrFail();

        $this->get(route('iso.show', $standard))
            ->assertOk()
            ->assertSee('<title>ISO 9001 Certification in Nepal | Quality Management System |', false)
            ->assertSee('<h1 class="heading-xl mt-4">ISO 9001 certification in Nepal</h1>', false)
            ->assertSee('Is ISO 9001 certification mandatory in Nepal?')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Service"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('<link rel="canonical" href="'.route('iso.show', $standard).'">', false)
            ->assertSee(route('iso.show', $other), false)
            ->assertSee(e(route('iso-requests.create', ['standard' => 'iso-9001'])), false);
    }

    public function test_hidden_or_unknown_standard_pages_are_not_found(): void
    {
        $standard = IsoStandard::query()->where('slug', 'iso-22000')->firstOrFail();
        $standard->update(['is_active' => false]);

        $this->get(route('iso.show', $standard))->assertNotFound();
        $this->get('/iso-certification/iso-99999')->assertNotFound();
    }

    public function test_every_page_describes_the_business_for_search_engines(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('"@type":"ProfessionalService"', false)
            ->assertSee('"addressCountry":"NP"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('<meta property="og:image"', false);

        $this->get(route('iso.index'))
            ->assertOk()
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertDontSee('"@type":"WebSite"', false);
    }

    public function test_analytics_and_verification_tags_render_only_when_configured(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('googletagmanager.com', false)
            ->assertDontSee('google-site-verification', false);

        config([
            'site.analytics.google_analytics_id' => 'G-ABC123XYZ',
            'site.analytics.google_site_verification' => 'verify-me-123',
            'site.analytics.bing_site_verification' => 'bing-456',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-ABC123XYZ', false)
            ->assertSee('<meta name="google-site-verification" content="verify-me-123">', false)
            ->assertSee('<meta name="msvalidate.01" content="bing-456">', false);
    }

    public function test_malformed_analytics_id_is_ignored(): void
    {
        config(['site.analytics.google_analytics_id' => "G-1');alert(1);//"]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('googletagmanager.com', false)
            ->assertDontSee('alert(1)', false);
    }

    public function test_home_page_is_found_for_iso_certification_in_nepal_whatever_the_slides_say(): void
    {
        HeroSlide::query()->update(['title' => 'Edited slide title']);

        $response = $this->get(route('home'))->assertOk();

        $this->assertSame(1, substr_count($response->getContent() ?: '', '<h1'));
        $response
            ->assertSee('<title>ISO Certification in Nepal | '.e(app(SiteSettings::class)->string('company_name')).'</title>', false)
            ->assertSee('<h1 class="sr-only">'.e(app(SiteSettings::class)->string('company_name')).': ISO certification in Nepal</h1>', false)
            ->assertSee('"alternateName":["GCNPL","GCNPL Pvt. Ltd."]', false)
            ->assertSee('"knowsAbout":["ISO certification in Nepal"', false);
    }

    public function test_home_page_tells_visitors_certificates_are_iaf_recognised(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['data-carousel', 'IAF-recognised accreditation', 'Your trusted ISO certification partner in Nepal', 'International Accreditation Forum (IAF)', 'What we do'], false)
            ->assertSee('href="https://www.iafcertsearch.org" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('Accredited under IAF MLA');
    }

    public function test_accreditation_logos_show_only_when_added_and_visible(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Accredited by');

        $visible = Accreditation::factory()->create(['name' => 'Example Accreditation Board', 'reference' => 'Reg. No. CB-042']);
        $hidden = Accreditation::factory()->inactive()->create(['name' => 'Hidden Board']);

        foreach ([route('home'), route('iso.index'), route('iso.show', IsoStandard::query()->firstOrFail())] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Accredited by')
                ->assertSee($visible->name)
                ->assertSee('Reg. No. CB-042')
                ->assertDontSee($hidden->name);
        }
    }

    public function test_inactive_content_is_hidden(): void
    {
        $standard = IsoStandard::query()->firstOrFail();
        $standard->update(['is_active' => false]);

        $this->get(route('iso.index'))
            ->assertOk()
            ->assertDontSee($standard->name);
    }

    public function test_products_can_be_filtered_by_category(): void
    {
        $tv = Product::query()->where('slug', 'samsung-55-qled-4k-smart-tv')->firstOrFail();

        $this->get(route('products.index', ['category' => 'smart-tvs']))
            ->assertOk()
            ->assertSee($tv->name)
            ->assertDontSee('Business Website');
    }

    public function test_unknown_category_shows_all_products(): void
    {
        $featured = Product::query()->visible()->where('is_featured', true)->firstOrFail();

        $this->get(route('products.index', ['category' => 'does-not-exist']))
            ->assertOk()
            ->assertSee($featured->name);
    }

    public function test_clients_page_shows_logos(): void
    {
        $client = Client::query()->where('name', 'Swostik Child Care & Montessori School')->firstOrFail();

        $this->assertSame('clients/swostik-child-care-montessori-school.webp', $client->logo_path);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('storage/clients/swostik-child-care-montessori-school.webp', false)
            ->assertSee('Swostik Child Care &amp; Montessori School', false)
            ->assertSee('Schools, Montessori centres and businesses across Nepal')
            ->assertDontSee('Himalayan Foods');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('storage/clients/swostik-child-care-montessori-school.webp', false)
            ->assertSee('Nepal Green Valley Secondary English Boarding School');
    }

    public function test_iso_request_form_preselects_standard_from_query(): void
    {
        $standard = IsoStandard::query()->where('slug', 'iso-27001')->firstOrFail();

        $this->get(route('iso-requests.create', ['standard' => 'iso-27001']))
            ->assertOk()
            ->assertSee('<option value="'.$standard->id.'" selected', false);
    }

    public function test_order_page_shows_product_and_offline_payment_notice(): void
    {
        $product = Product::query()->visible()->firstOrFail();

        $this->get(route('orders.create', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('No online payment needed.')
            ->assertSee('noindex', false);
    }

    public function test_order_page_for_inactive_product_is_not_found(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->get(route('orders.create', $product))->assertNotFound();
    }

    public function test_contact_page_can_show_enquiry_form_with_service_preselected(): void
    {
        $this->get(route('contact', ['service' => 'smart_tv']))
            ->assertOk()
            ->assertSee(route('enquiries.store'), false)
            ->assertSee('<option value="smart_tv" selected', false);
    }

    public function test_contact_page_shows_message_form_by_default(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee(route('contact.store'), false)
            ->assertDontSee(route('enquiries.store'), false);
    }

    public function test_thank_you_page_redirects_home_without_a_submission(): void
    {
        $this->get(route('thank-you'))->assertRedirect(route('home'));
    }

    public function test_structured_data_for_search_engines_is_valid_json(): void
    {
        $product = Product::query()->firstOrFail();

        foreach ([route('home'), route('products.show', $product), route('iso.index')] as $url) {
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->get($url)->assertOk()->getContent() ?: '', $matches);

            $this->assertNotEmpty($matches[1], $url);
            foreach ($matches[1] as $json) {
                $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
                $this->assertIsArray($data);
                $this->assertSame('https://schema.org', $data['@context'] ?? null, $url);
            }
        }
    }

    public function test_thank_you_page_is_not_indexed(): void
    {
        $this->withSession(['submission' => ['type' => 'contact', 'reference' => 'MSG-00001', 'email' => 'a@example.com']])
            ->get(route('thank-you'))
            ->assertOk()
            ->assertSee('MSG-00001')
            ->assertSee('noindex', false);
    }

    public function test_testimonials_page_no_longer_exists(): void
    {
        $this->get('/testimonials')->assertNotFound();
    }

    public function test_sitemap_lists_pages_and_active_products(): void
    {
        $active = Product::query()->visible()->firstOrFail();
        $inactive = Product::factory()->inactive()->create();

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
            ->assertSee(route('iso.index'), false)
            ->assertSee(route('iso.show', IsoStandard::query()->firstOrFail()), false)
            ->assertSee(route('products.show', $active), false)
            ->assertDontSee(route('products.show', $inactive), false)
            ->assertDontSee('/order', false);
    }

    public function test_robots_blocks_indexing_outside_production(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /');
    }

    public function test_robots_allows_indexing_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /products/*/order')
            ->assertSee('Sitemap: '.route('sitemap'));
    }
}
