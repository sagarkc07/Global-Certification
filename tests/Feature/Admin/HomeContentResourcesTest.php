<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Accreditations\Pages\CreateAccreditation;
use App\Filament\Resources\Accreditations\Pages\EditAccreditation;
use App\Filament\Resources\Accreditations\Pages\ListAccreditations;
use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Filament\Resources\GalleryImages\Pages\EditGalleryImage;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Filament\Resources\HeroSlides\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\EditHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\ListHeroSlides;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Support\WebsiteFields;
use App\Models\Accreditation;
use App\Models\Client;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HomeContentResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_can_list_home_content(): void
    {
        $slides = HeroSlide::factory()->count(2)->create();
        $services = Service::factory()->count(2)->create();
        $clients = Client::factory()->count(2)->create();
        $photos = GalleryImage::factory()->count(2)->create();

        Livewire::test(ListHeroSlides::class)->assertOk()->assertCanSeeTableRecords($slides);
        Livewire::test(ListServices::class)->assertOk()->assertCanSeeTableRecords($services);
        Livewire::test(ListClients::class)->assertOk()->assertCanSeeTableRecords($clients);
        Livewire::test(ListGalleryImages::class)->assertOk()->assertCanSeeTableRecords($photos);
    }

    public function test_admin_can_create_a_hero_slide_that_is_appended_to_the_end(): void
    {
        HeroSlide::factory()->create(['sort_order' => 5]);

        Livewire::test(CreateHeroSlide::class)
            ->fillForm([
                'eyebrow' => 'Smart TVs',
                'title' => 'Festive offers on OLED TVs',
                'subtitle' => 'Free wall mounting this month.',
                'primary_label' => 'Shop now',
                'primary_url' => '/products?category=smart-tvs',
                'secondary_label' => 'Call us',
                'secondary_url' => 'https://example.com/contact',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $slide = HeroSlide::query()->where('title', 'Festive offers on OLED TVs')->firstOrFail();

        $this->assertSame(6, $slide->sort_order);
        $this->assertSame([
            ['label' => 'Shop now', 'url' => '/products?category=smart-tvs'],
            ['label' => 'Call us', 'url' => 'https://example.com/contact'],
        ], $slide->actions());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeLinks(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'data uri' => ['data:text/html,hi'],
            'protocol relative' => ['//evil.example.com'],
            'backslash trick' => ['/\\evil.example.com'],
            'bare domain' => ['example.com'],
        ];
    }

    #[DataProvider('unsafeLinks')]
    public function test_hero_slide_links_must_be_relative_or_http(string $url): void
    {
        Livewire::test(CreateHeroSlide::class)
            ->fillForm(['title' => 'Slide', 'primary_label' => 'Go', 'primary_url' => $url])
            ->call('create')
            ->assertHasFormErrors(['primary_url']);

        $this->assertSame(0, HeroSlide::query()->count());
    }

    public function test_admin_can_edit_a_hero_slide(): void
    {
        $slide = HeroSlide::factory()->create();

        Livewire::test(EditHeroSlide::class, ['record' => $slide->getRouteKey()])
            ->fillForm(['title' => 'Updated headline', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $slide->refresh();
        $this->assertSame('Updated headline', $slide->title);
        $this->assertFalse($slide->is_active);
    }

    public function test_admin_can_put_a_slide_photo_on_the_right_half(): void
    {
        $slide = HeroSlide::factory()->create();

        Livewire::test(EditHeroSlide::class, ['record' => $slide->getRouteKey()])
            ->fillForm(['image_on_right' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($slide->refresh()->image_on_right);
    }

    public function test_admin_can_create_a_service(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'title' => 'CCTV installation',
                'summary' => 'Cameras for offices and warehouses.',
                'link_label' => 'Explore more',
                'link_url' => '/contact',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('/contact', Service::query()->where('title', 'CCTV installation')->value('link_url'));
    }

    public function test_image_uploads_shrink_oversized_photos_and_offer_a_crop_in_the_frame_shape(): void
    {
        $photo = WebsiteFields::image('image_path', 'gallery', 'Photo', null, '3:4');

        $this->assertSame('contain', $photo->getAutomaticallyResizeImagesMode());
        $this->assertSame('2400', $photo->getAutomaticallyResizeImagesWidth());
        $this->assertSame('2400', $photo->getAutomaticallyResizeImagesHeight());
        $this->assertFalse($photo->shouldAutomaticallyUpscaleImagesWhenResizing());
        $this->assertTrue($photo->hasImageEditor());

        $ratios = $photo->getImageEditorAspectRatioOptionsForJs();
        $this->assertSame(0.75, array_values($ratios)[0]);
        $this->assertCount(2, $ratios);

        $logo = WebsiteFields::image('logo_path', 'clients', 'Logo');

        $this->assertSame('contain', $logo->getAutomaticallyResizeImagesMode());
        $this->assertFalse($logo->hasImageEditor());
    }

    public function test_software_and_websites_admin_page_is_gone(): void
    {
        $this->get('/admin/features')->assertNotFound();
    }

    public function test_admin_can_add_a_gallery_photo_to_the_end(): void
    {
        GalleryImage::factory()->create(['sort_order' => 4]);

        Livewire::test(CreateGalleryImage::class)
            ->fillForm([
                'title' => 'ISO 9001 audit at a Pokhara dairy',
                'image_path' => UploadedFile::fake()->image('audit.jpg', 900, 1200),
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $photo = GalleryImage::query()->where('title', 'ISO 9001 audit at a Pokhara dairy')->firstOrFail();

        $this->assertSame(5, $photo->sort_order);
        $this->assertStringStartsWith('gallery/', $photo->image_path);
        Storage::disk('public')->assertExists($photo->image_path);
    }

    public function test_gallery_photo_needs_an_image_and_a_description(): void
    {
        Livewire::test(CreateGalleryImage::class)
            ->fillForm(['title' => '', 'image_path' => null])
            ->call('create')
            ->assertHasFormErrors(['title' => 'required', 'image_path' => 'required']);

        $this->assertSame(0, GalleryImage::query()->count());
    }

    public function test_uploads_are_named_by_the_site_not_by_the_uploaded_file_name(): void
    {
        Livewire::test(CreateGalleryImage::class)
            ->fillForm([
                'title' => 'Renamed upload',
                'image_path' => UploadedFile::fake()->image('Photo From Phone.JPEG', 900, 600),
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateGalleryImage::class)
            ->fillForm([
                'title' => 'Disguised page',
                'image_path' => UploadedFile::fake()->createWithContent('page.html', UploadedFile::fake()->image('real.jpg')->getContent()),
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $path = GalleryImage::query()->where('title', 'Renamed upload')->value('image_path');

        $this->assertIsString($path);
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_admin_can_hide_a_gallery_photo(): void
    {
        $photo = GalleryImage::factory()->create();
        Storage::disk('public')->put($photo->image_path, UploadedFile::fake()->image('photo.jpg')->getContent());

        Livewire::test(EditGalleryImage::class, ['record' => $photo->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($photo->refresh()->is_active);
    }

    public function test_admin_can_add_a_client_without_a_logo(): void
    {
        Livewire::test(CreateClient::class)
            ->fillForm([
                'name' => 'Bhaktapur Handicrafts',
                'industry' => 'Handicrafts',
                'show_on_home' => true,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $client = Client::query()->where('name', 'Bhaktapur Handicrafts')->firstOrFail();

        $this->assertNull($client->logo_path);
        $this->assertTrue($client->showsName());
        $this->assertSame('BH', $client->initials());
    }

    public function test_admin_can_hide_a_client_from_the_home_page(): void
    {
        $client = Client::factory()->create();

        Livewire::test(EditClient::class, ['record' => $client->getRouteKey()])
            ->fillForm(['show_on_home' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($client->refresh()->show_on_home);
    }

    public function test_admin_can_list_and_add_accreditation_logos(): void
    {
        $existing = Accreditation::factory()->count(2)->create();

        Livewire::test(ListAccreditations::class)->assertOk()->assertCanSeeTableRecords($existing);

        Livewire::test(CreateAccreditation::class)
            ->fillForm([
                'name' => 'Example Accreditation Service',
                'reference' => 'Reg. No. CB-007',
                'url' => 'https://example.com/verify/cb-007',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $accreditation = Accreditation::query()->where('name', 'Example Accreditation Service')->firstOrFail();

        $this->assertSame('Reg. No. CB-007', $accreditation->reference);
        $this->assertSame('https://example.com/verify/cb-007', $accreditation->link());
        $this->assertSame(3, $accreditation->sort_order);
    }

    public function test_accreditation_verification_link_must_be_safe(): void
    {
        Livewire::test(CreateAccreditation::class)
            ->fillForm(['name' => 'Board', 'url' => 'javascript:alert(1)'])
            ->call('create')
            ->assertHasFormErrors(['url']);

        $this->assertSame(0, Accreditation::query()->count());
    }

    public function test_admin_can_hide_an_accreditation(): void
    {
        $accreditation = Accreditation::factory()->create();

        Livewire::test(EditAccreditation::class, ['record' => $accreditation->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($accreditation->refresh()->is_active);
    }

    public function test_admin_can_add_an_expert_with_photo_position_description_and_message(): void
    {
        $existing = TeamMember::factory()->count(2)->create();

        Livewire::test(ListTeamMembers::class)->assertOk()->assertCanSeeTableRecords($existing);

        Livewire::test(CreateTeamMember::class)
            ->fillForm([
                'name' => 'Pema Lama',
                'role' => 'Senior Auditor',
                'bio' => 'Audits food safety systems for dairies and exporters.',
                'message' => 'We look at how your kitchen really works.',
                'photo_path' => UploadedFile::fake()->image('pema.jpg', 600, 750),
                'show_on_home' => true,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $expert = TeamMember::query()->where('name', 'Pema Lama')->firstOrFail();

        $this->assertSame('Senior Auditor', $expert->role);
        $this->assertSame('Audits food safety systems for dairies and exporters.', $expert->bio);
        $this->assertTrue($expert->show_on_home);
        $this->assertSame(3, $expert->sort_order);
        $this->assertNotNull($expert->photo_path);
        $this->assertStringStartsWith('team/', $expert->photo_path);
        Storage::disk('public')->assertExists($expert->photo_path);
    }

    public function test_expert_needs_a_name_and_position(): void
    {
        Livewire::test(CreateTeamMember::class)
            ->fillForm(['name' => '', 'role' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'role' => 'required']);
    }

    public function test_admin_can_take_an_expert_off_the_home_page(): void
    {
        $expert = TeamMember::factory()->create();

        Livewire::test(EditTeamMember::class, ['record' => $expert->getRouteKey()])
            ->fillForm(['show_on_home' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($expert->refresh()->show_on_home);
    }

    /**
     * @return array<string, array{class-string, class-string<Model>}>
     */
    public static function listPages(): array
    {
        return [
            'hero slides' => [ListHeroSlides::class, HeroSlide::class],
            'services' => [ListServices::class, Service::class],
            'clients' => [ListClients::class, Client::class],
            'gallery' => [ListGalleryImages::class, GalleryImage::class],
            'experts' => [ListTeamMembers::class, TeamMember::class],
            'accreditations' => [ListAccreditations::class, Accreditation::class],
        ];
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('listPages')]
    public function test_admin_can_delete_a_row_straight_from_the_list(string $page, string $model): void
    {
        [$doomed, $kept] = $model::factory()->count(2)->create();

        Livewire::test($page)
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($doomed))
            ->callAction(TestAction::make(DeleteAction::class)->table($doomed));

        $this->assertModelMissing($doomed);
        $this->assertModelExists($kept);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPaths(): array
    {
        return [
            'accreditations' => ['/admin/accreditations'],
            'experts' => ['/admin/team-members'],
            'hero slides' => ['/admin/hero-slides'],
            'services' => ['/admin/services'],
            'clients' => ['/admin/clients'],
            'gallery' => ['/admin/gallery-images'],
        ];
    }

    #[DataProvider('adminPaths')]
    public function test_admin_pages_open(string $path): void
    {
        $this->get($path)->assertOk();
        $this->get($path.'/create')->assertOk();
    }

    #[DataProvider('adminPaths')]
    public function test_customers_cannot_manage_home_content(string $path): void
    {
        $this->actingAs(User::factory()->create());

        $this->get($path)->assertForbidden();
    }
}
