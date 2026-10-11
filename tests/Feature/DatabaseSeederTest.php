<?php

namespace Tests\Feature;

use App\Enums\FeatureGroup;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Feature;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\Product;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_it_seeds_demo_admin_and_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(UserRole::Admin, User::query()->where('email', 'admin@example.com')->firstOrFail()->role);
        $this->assertSame(UserRole::Customer, User::query()->where('email', 'customer@example.com')->firstOrFail()->role);
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);

        $this->app->make(DatabaseSeeder::class)->run();
    }

    public function test_site_content_seeder_is_idempotent_and_publishes_images(): void
    {
        $this->seed(SiteContentSeeder::class);
        $products = Product::query()->count();
        $clients = Client::query()->count();

        $this->seed(SiteContentSeeder::class);

        $this->assertSame($products, Product::query()->count());
        $this->assertSame($clients, Client::query()->count());
        $this->assertGreaterThanOrEqual(16, Product::query()->whereNotNull('screen_size')->count());
        $this->assertSame(0, Client::query()->whereNull('logo_path')->count());
        Storage::disk('public')->assertExists('clients/srijana-secondary-school.webp');
    }

    public function test_site_content_seeder_fills_home_sections_once(): void
    {
        $this->seed(SiteContentSeeder::class);

        $this->assertSame(4, HeroSlide::query()->count());
        $this->assertSame(4, Service::query()->count());
        $this->assertSame(6, Feature::query()->where('group', FeatureGroup::Software)->count());
        $this->assertSame(6, Feature::query()->where('group', FeatureGroup::Web)->count());

        HeroSlide::query()->firstOrFail()->delete();
        Service::query()->delete();

        $this->seed(SiteContentSeeder::class);

        $this->assertSame(3, HeroSlide::query()->count(), 'Slides removed in admin must not come back.');
        $this->assertSame(4, Service::query()->count(), 'An emptied section is seeded again.');
    }

    public function test_site_content_seeder_keeps_logos_changed_in_admin(): void
    {
        $this->seed(SiteContentSeeder::class);
        Client::query()->where('name', 'NextWave')->update(['logo_path' => 'clients/custom.png']);

        $this->seed(SiteContentSeeder::class);

        $this->assertSame('clients/custom.png', Client::query()->where('name', 'NextWave')->value('logo_path'));
    }

    public function test_site_content_seeder_replaces_the_sample_clients_with_the_real_clients_once(): void
    {
        Client::factory()->create(['name' => 'Gorkha Logistics']);
        $own = Client::factory()->create(['name' => 'Bhairahawa Traders', 'sort_order' => 50]);

        $this->seed(SiteContentSeeder::class);

        $clients = Client::query()->visible()->get();
        $this->assertFalse(Client::query()->where('name', 'Gorkha Logistics')->exists());
        $this->assertSame(11, $clients->count());
        $this->assertSame('Devdaha English Boarding High School', $clients->first()?->name);
        $this->assertTrue($own->is($clients->last()), 'Clients added in admin stay.');
        $real = $clients->reject(fn (Client $client): bool => $own->is($client));
        $this->assertTrue($real->every(fn (Client $client): bool => $client->logo_path !== null && str_ends_with($client->logo_path, '.webp')));
        $this->assertTrue($real->every(fn (Client $client): bool => $client->showsName()), 'Small round badges always get the name beside them.');
        Storage::disk('public')->assertExists('clients/swostik-child-care-montessori-school.webp');
        Storage::disk('public')->assertExists('clients/lumbini-aawasiya-madhyamik-vidhyalaya.webp');

        Client::query()->where('name', 'Maria Montessori')->delete();
        $this->seed(SiteContentSeeder::class);

        $this->assertSame(10, Client::query()->count(), 'Clients removed in admin must not come back.');
    }

    public function test_site_content_seeder_replaces_the_sample_team_with_the_real_team_once(): void
    {
        TeamMember::factory()->create(['name' => 'Sita Karki']);

        $this->seed(SiteContentSeeder::class);

        $this->assertSame(
            ['Surya KC', 'Ishor Gaire', 'Narayan Prasad Dawadi', 'Rabin Rana Magar'],
            TeamMember::query()->visible()->pluck('name')->all(),
        );
        $this->assertFalse(TeamMember::query()->where('name', 'Sita Karki')->exists());
        $this->assertSame(4, TeamMember::query()->where('show_on_home', true)->whereNotNull('photo_path')->count());
        Storage::disk('public')->assertExists('team/surya-kc.jpg');
        Storage::disk('public')->assertExists('team/narayan-prasad-dawadi.jpg');
        $this->assertStringContainsString('guiding organizations towards sustainable growth', (string) TeamMember::query()->where('name', 'Surya KC')->value('message'));
        $this->assertTrue(TeamMember::query()->get()->every(fn (TeamMember $member): bool => mb_strlen((string) $member->bio) <= 500));

        TeamMember::query()->where('name', 'Rabin Rana Magar')->delete();
        $this->seed(SiteContentSeeder::class);

        $this->assertSame(3, TeamMember::query()->count(), 'People removed in admin must not come back.');
    }

    public function test_site_content_seeder_adds_event_photos_once_ahead_of_older_pictures(): void
    {
        $sample = GalleryImage::factory()->create(['image_path' => 'gallery/iso-audit.jpg', 'sort_order' => 1]);
        $own = GalleryImage::factory()->create(['image_path' => 'gallery/office.jpg', 'sort_order' => 2]);

        $this->seed(SiteContentSeeder::class);

        $visible = GalleryImage::query()->visible()->get();
        $this->assertSame(11, $visible->count());
        $this->assertSame('gallery/event-mou-basgadhi-united-public-school.jpg', $visible->first()?->image_path);
        $this->assertTrue($own->is($visible->last()), 'Photos added in admin stay, after the event photos.');
        $this->assertFalse($sample->refresh()->is_active, 'Stock sample pictures are switched off.');
        Storage::disk('public')->assertExists('gallery/event-parenting-programme-welcome.jpg');

        GalleryImage::query()->where('image_path', 'like', 'gallery/event-%')->limit(3)->get()->each->delete();
        $this->seed(SiteContentSeeder::class);

        $this->assertSame(7, GalleryImage::query()->where('image_path', 'like', 'gallery/event-%')->count(), 'Photos removed in admin must not come back.');
    }
}
