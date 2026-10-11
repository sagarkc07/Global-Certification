<?php

namespace Database\Seeders;

use App\Enums\FeatureGroup;
use App\Enums\FestivalTheme;
use App\Enums\PanelType;
use App\Enums\SmartPlatform;
use App\Enums\StockStatus;
use App\Enums\TvResolution;
use App\Models\Client;
use App\Models\Feature;
use App\Models\FestivalGreeting;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\IsoStandard;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\TeamMember;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Starter website content. Safe to run in production and safe to re-run:
 *   php artisan db:seed --class=SiteContentSeeder --force
 * Existing rows are matched by slug/name and updated, never duplicated.
 * Sample image files are copied to the public disk only when they are missing.
 */
class SiteContentSeeder extends Seeder
{
    /** Placeholder TVs from the first content draft, replaced by the catalogue below. */
    private const LEGACY_PRODUCT_SLUGS = ['43-4k-smart-tv', '55-4k-smart-tv', '65-4k-qled-smart-tv'];

    private const SAMPLE_TEAM_NAMES = ['Ramesh Shrestha', 'Sita Karki', 'Bikash Thapa', 'Anjali Gurung'];

    private const SAMPLE_CLIENT_NAMES = [
        'Himalayan Foods Pvt. Ltd.', 'Everest Steel Industries', 'Kathmandu Pharma Lab', 'Annapurna Hydro Power', 'Lumbini Agro Products',
        'Sagarmatha Construction', 'Pokhara Dairy Udhyog', 'Nepal Tech Solutions', 'Janakpur Garments', 'Gorkha Logistics',
    ];

    /** Stock pictures from the first content draft, switched off once the real event photos are added. */
    private const SAMPLE_GALLERY_PATHS = [
        'gallery/iso-certificate.jpg', 'gallery/iso-audit.jpg', 'gallery/certificate-stamp.jpg', 'gallery/software-team.jpg',
        'gallery/tv-boardroom.webp', 'gallery/website-devices.webp', 'gallery/iso-document-kit.webp', 'gallery/mobile-app.webp',
    ];

    public function run(): void
    {
        $this->seedIsoStandards();
        $this->seedProducts();

        // Home page sections are starter content: seeded once, then owned by the admin panel.
        if (! HeroSlide::query()->exists()) {
            $this->seedHeroSlides();
        }

        if (! Service::query()->exists()) {
            $this->seedServices();
        }

        if (! Feature::query()->exists()) {
            $this->seedFeatures();
        }

        // Real event photos are added once; afterwards the gallery is owned by the admin panel.
        if (! GalleryImage::query()->where('image_path', 'like', 'gallery/event-%')->exists()) {
            $this->seedGallery();
        }

        $this->seedClients();
        $this->seedTeam();

        if (! FestivalGreeting::query()->exists()) {
            $this->seedFestivalGreetings();
        }
    }

    /**
     * Sample greetings for the main festivals, scheduled in Nepal time. Festival dates follow
     * the lunar calendar, so staff should check each date against the official calendar.
     */
    private function seedFestivalGreetings(): void
    {
        $greetings = [
            ['Dashain 2083', FestivalTheme::Dashain, '2026-10-11 06:00', '2026-10-26 00:00'],
            ['Tihar 2083', FestivalTheme::Tihar, '2026-11-05 06:00', '2026-11-12 00:00'],
            ['Christmas and New Year 2027', FestivalTheme::ChristmasNewYear, '2026-12-24 06:00', '2027-01-02 00:00'],
            ['Holi 2083', FestivalTheme::Holi, '2027-03-20 06:00', '2027-03-23 00:00'],
            ['Nepali New Year 2084', FestivalTheme::NepaliNewYear, '2027-04-13 06:00', '2027-04-16 00:00'],
            ['Teej 2084', FestivalTheme::Teej, '2027-09-02 06:00', '2027-09-05 00:00'],
        ];

        foreach ($greetings as [$name, $theme, $start, $end]) {
            $startsAt = CarbonImmutable::parse($start, config('site.timezone'));

            FestivalGreeting::query()->create([
                'name' => $name,
                'theme' => $theme,
                ...$theme->suggestedText($startsAt),
                'link_label' => 'Request ISO certification',
                'starts_at' => $startsAt->utc(),
                'ends_at' => CarbonImmutable::parse($end, config('site.timezone'))->utc(),
                'is_active' => true,
            ]);
        }
    }

    private function seedIsoStandards(): void
    {
        // ISO 21001 and ISO 9001 are the main services; the other standards are listed more briefly.
        $standards = [
            [
                'code' => 'ISO 21001:2018',
                'slug' => 'iso-21001',
                'name' => 'Educational Organizations Management System',
                'color' => 'sky',
                'is_featured' => true,
                'short_description' => 'The ISO standard made for schools, colleges and training institutes: better learning, confident parents and a well-run institution.',
                'description' => 'ISO 21001 sets out the requirements for a management system in educational organisations. It follows the same structure as ISO 9001 but puts learners, parents and staff at the centre, helping schools, colleges, universities and training institutes plan teaching, meet every learner’s needs and keep improving.',
                'benefits' => ['Learner-focused teaching and assessment', 'Greater trust from parents and students', 'Clear roles, policies and records for staff', 'Stand out when admitting new students'],
            ],
            [
                'code' => 'ISO 9001:2015',
                'slug' => 'iso-9001',
                'name' => 'Quality Management System',
                'color' => 'teal',
                'is_featured' => true,
                'short_description' => 'The world’s most recognised standard for consistent quality and customer satisfaction.',
                'description' => 'ISO 9001 sets out the criteria for a quality management system. It helps organisations of any size deliver products and services that consistently meet customer and regulatory requirements, and continually improve.',
                'benefits' => ['Win tenders that require ISO 9001', 'Consistent, documented processes', 'Higher customer satisfaction', 'Fewer errors and less waste'],
            ],
            [
                'code' => 'ISO 14001:2015',
                'slug' => 'iso-14001',
                'name' => 'Environmental Management System',
                'color' => 'emerald',
                'short_description' => 'Reduce your environmental impact and meet legal obligations with confidence.',
                'description' => 'ISO 14001 provides a framework for managing environmental responsibilities: controlling waste, emissions and resource use while complying with environmental laws in Nepal and abroad.',
                'benefits' => ['Demonstrate environmental commitment', 'Lower energy and waste costs', 'Legal compliance', 'Stronger brand reputation'],
            ],
            [
                'code' => 'ISO 45001:2018',
                'slug' => 'iso-45001',
                'name' => 'Occupational Health & Safety',
                'color' => 'gold',
                'short_description' => 'Protect your people with a proven health and safety management system.',
                'description' => 'ISO 45001 helps organisations prevent work-related injury and ill health by identifying hazards, controlling risks and building a strong safety culture.',
                'benefits' => ['Fewer workplace incidents', 'Lower insurance costs', 'Improved staff morale', 'Compliance with labour laws'],
            ],
            [
                'code' => 'ISO/IEC 27001:2022',
                'slug' => 'iso-27001',
                'name' => 'Information Security Management',
                'color' => 'navy',
                'short_description' => 'Keep customer and business data safe from cyber threats and breaches.',
                'description' => 'ISO/IEC 27001 is the international standard for information security. It helps you protect confidential data, manage cyber risks and earn the trust of banks, clients and partners.',
                'benefits' => ['Protect sensitive data', 'Meet bank and client security requirements', 'Reduce cyber risk', 'Structured incident response'],
            ],
            [
                'code' => 'ISO 22000:2018',
                'slug' => 'iso-22000',
                'name' => 'Food Safety Management',
                'color' => 'rose',
                'short_description' => 'Ensure safe food from farm to fork across the entire supply chain.',
                'description' => 'ISO 22000 combines HACCP principles with a management system approach, helping food producers, processors and caterers control food safety hazards and export with confidence.',
                'benefits' => ['Safer products for consumers', 'Access to export markets', 'HACCP-based hazard control', 'Supplier and retailer confidence'],
            ],
        ];

        foreach ($standards as $index => $standard) {
            IsoStandard::query()->updateOrCreate(
                ['slug' => $standard['slug']],
                ['is_featured' => false, ...$standard, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }
    }

    private function seedProducts(): void
    {
        $categories = [
            'smart-tvs' => ['Smart TVs', 'tv'],
            'software-development' => ['Software Development', 'code'],
            'website-packages' => ['Website Packages', 'globe'],
            'iso-document-kits' => ['ISO Document Kits', 'document'],
        ];

        /** @var array<string, int> $categoryIds */
        $categoryIds = [];
        $sortOrder = 0;

        foreach ($categories as $slug => [$name, $icon]) {
            $categoryIds[$slug] = ProductCategory::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'icon' => $icon, 'sort_order' => ++$sortOrder],
            )->id;
        }

        Product::query()->whereIn('slug', self::LEGACY_PRODUCT_SLUGS)->delete();

        foreach ($this->televisions() as $index => $tv) {
            $images = array_values(array_filter(array_map(
                fn (string $image): ?string => $this->publishImage('products', $image),
                $tv['images'],
            )));

            Product::query()->updateOrCreate(
                ['slug' => $tv['slug']],
                [
                    'product_category_id' => $categoryIds['smart-tvs'],
                    'name' => $tv['name'],
                    'brand' => $tv['brand'],
                    'model_number' => $tv['model'],
                    'screen_size' => $tv['size'],
                    'resolution' => $tv['resolution'],
                    'panel_type' => $tv['panel'],
                    'smart_platform' => $tv['platform'],
                    'refresh_rate' => $tv['hz'],
                    'short_description' => $tv['summary'],
                    'description' => $tv['description'],
                    'highlights' => $tv['highlights'],
                    'specifications' => [
                        'HDR' => $tv['hdr'],
                        'Audio' => $tv['audio'],
                        'Connectivity' => $tv['ports'],
                        'Voice assistant' => $tv['voice'],
                        'Warranty' => $tv['warranty'],
                    ],
                    'price' => $tv['price'],
                    'price_note' => $tv['price'] === null ? 'Contact us for current pricing and availability' : null,
                    'stock_status' => $tv['stock'],
                    'image_path' => $images[0] ?? null,
                    'gallery' => array_slice($images, 1) ?: null,
                    'is_featured' => $tv['featured'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        foreach ($this->services() as $index => $service) {
            Product::query()->updateOrCreate(
                ['slug' => str($service['name'])->slug()->toString()],
                [
                    'product_category_id' => $categoryIds[$service['category']],
                    'name' => $service['name'],
                    'short_description' => $service['summary'],
                    'description' => $service['description'],
                    'highlights' => $service['highlights'],
                    'specifications' => $service['specifications'],
                    'price' => $service['price'],
                    'price_note' => $service['price_note'],
                    'image_path' => $this->publishImage('products', $service['image']),
                    'is_featured' => $service['featured'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return list<array{slug: string, name: string, brand: string, model: string, size: int, resolution: TvResolution, panel: PanelType, platform: SmartPlatform, hz: int, price: int|null, stock: StockStatus, featured: bool, summary: string, description: string, highlights: list<string>, hdr: string, audio: string, ports: string, voice: string, warranty: string, images: list<string>}>
     */
    private function televisions(): array
    {
        $standardPorts = '3 × HDMI, 2 × USB, Wi-Fi 5, Bluetooth 5.2, Ethernet';
        $premiumPorts = '4 × HDMI 2.1 (eARC), 2 × USB, Wi-Fi 6, Bluetooth 5.3, Ethernet';

        return [
            [
                'slug' => 'samsung-43-crystal-uhd-4k-smart-tv', 'name' => 'Samsung 43" Crystal UHD 4K Smart TV', 'brand' => 'Samsung', 'model' => 'UA43DU7700',
                'size' => 43, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Led, 'platform' => SmartPlatform::Tizen, 'hz' => 60,
                'price' => 54900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'Sharp 4K picture with Crystal Processor 4K and Samsung Tizen apps for bedrooms and small offices.',
                'description' => "A dependable 43-inch 4K TV with the Crystal Processor 4K upscaling HD broadcasts and streams to near-4K detail.\n\nTizen gives you Netflix, YouTube and Prime Video out of the box, plus SmartThings to control compatible home devices.",
                'highlights' => ['Crystal Processor 4K upscaling', 'HDR10+ support', 'Slim bezel design', 'SmartThings hub built in'],
                'hdr' => 'HDR10+, HLG', 'audio' => '20 W, Object Tracking Sound Lite', 'ports' => $standardPorts, 'voice' => 'Bixby, Alexa built in', 'warranty' => '2 years',
                'images' => ['tv-front-mountains', 'tv-angle-tea', 'tv-living-room'],
            ],
            [
                'slug' => 'samsung-55-qled-4k-smart-tv', 'name' => 'Samsung 55" QLED 4K Smart TV', 'brand' => 'Samsung', 'model' => 'QA55Q60D',
                'size' => 55, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Qled, 'platform' => SmartPlatform::Tizen, 'hz' => 60,
                'price' => 104900, 'stock' => StockStatus::InStock, 'featured' => true,
                'summary' => 'Quantum Dot colour, AirSlim design and Dual LED backlighting for bright, natural pictures.',
                'description' => "Quantum Dot technology produces a billion shades of colour that stay vivid even in bright Kathmandu living rooms.\n\nThe AirSlim profile sits almost flush against the wall, and Q-Symphony pairs the TV speakers with a Samsung soundbar.",
                'highlights' => ['100% colour volume with Quantum Dot', 'Quantum HDR', 'AirSlim wall-hugging design', 'Q-Symphony soundbar sync'],
                'hdr' => 'Quantum HDR, HDR10+', 'audio' => '20 W, Object Tracking Sound Lite', 'ports' => $standardPorts, 'voice' => 'Bixby, Alexa built in', 'warranty' => '2 years',
                'images' => ['tv-front-ocean', 'tv-angle-tea', 'tv-living-room'],
            ],
            [
                'slug' => 'samsung-65-neo-qled-4k-smart-tv', 'name' => 'Samsung 65" Neo QLED 4K Smart TV', 'brand' => 'Samsung', 'model' => 'QA65QN90D',
                'size' => 65, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::MiniLed, 'platform' => SmartPlatform::Tizen, 'hz' => 144,
                'price' => 279900, 'stock' => StockStatus::LowStock, 'featured' => false,
                'summary' => 'Quantum Mini LED backlight with 144 Hz motion for cinema-grade contrast and smooth gaming.',
                'description' => "Thousands of Quantum Mini LEDs deliver deep blacks and intense highlights, with an anti-glare screen for rooms with large windows.\n\nWith 144 Hz refresh and four HDMI 2.1 ports, it is equally suited to sport, films and next-generation consoles.",
                'highlights' => ['Quantum Mini LED backlight', '144 Hz with FreeSync Premium Pro', 'Anti-glare matte screen', 'Dolby Atmos sound'],
                'hdr' => 'Neo Quantum HDR+, HDR10+ Adaptive', 'audio' => '60 W 4.2.2 ch, Dolby Atmos', 'ports' => $premiumPorts, 'voice' => 'Bixby, Alexa built in', 'warranty' => '2 years',
                'images' => ['tv-front-mountains', 'tv-living-room', 'tv-boardroom'],
            ],
            [
                'slug' => 'samsung-85-neo-qled-8k-smart-tv', 'name' => 'Samsung 85" Neo QLED 8K Smart TV', 'brand' => 'Samsung', 'model' => 'QA85QN900D',
                'size' => 85, 'resolution' => TvResolution::Uhd8k, 'panel' => PanelType::MiniLed, 'platform' => SmartPlatform::Tizen, 'hz' => 120,
                'price' => null, 'stock' => StockStatus::OnOrder, 'featured' => false,
                'summary' => 'Flagship 8K Mini LED display for executive boardrooms, showrooms and home cinemas.',
                'description' => "Samsung's flagship 8K panel with AI upscaling turns 4K and HD content into razor-sharp imagery on a vast 85-inch canvas.\n\nWe arrange delivery, wall mounting and calibration as part of every installation.",
                'highlights' => ['Native 8K resolution with AI upscaling', 'Infinity One near-borderless design', 'Professional installation included', 'Dolby Atmos 6.2.4 channel audio'],
                'hdr' => 'Neo Quantum HDR 8K Pro, HDR10+', 'audio' => '90 W 6.2.4 ch, Dolby Atmos', 'ports' => $premiumPorts, 'voice' => 'Bixby, Alexa built in', 'warranty' => '2 years',
                'images' => ['tv-front-ocean', 'tv-boardroom', 'tv-living-room'],
            ],
            [
                'slug' => 'lg-55-oled-evo-4k-smart-tv', 'name' => 'LG 55" OLED evo 4K Smart TV', 'brand' => 'LG', 'model' => 'OLED55C4',
                'size' => 55, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Oled, 'platform' => SmartPlatform::WebOs, 'hz' => 144,
                'price' => 219900, 'stock' => StockStatus::InStock, 'featured' => true,
                'summary' => 'Self-lit OLED pixels for perfect black, infinite contrast and a 144 Hz gaming-ready panel.',
                'description' => "Every one of the 8 million pixels produces its own light, so blacks are truly black and colours stay accurate from any angle.\n\nThe α9 AI processor optimises picture and sound scene by scene, and webOS keeps all your apps one click away.",
                'highlights' => ['Self-lit OLED evo pixels', 'α9 Gen7 AI processor', 'Dolby Vision and Dolby Atmos', 'NVIDIA G-SYNC compatible, 144 Hz'],
                'hdr' => 'Dolby Vision, HDR10, HLG', 'audio' => '40 W 2.2 ch, Dolby Atmos', 'ports' => $premiumPorts, 'voice' => 'LG ThinQ AI, Alexa', 'warranty' => '2 years',
                'images' => ['tv-oled-abstract', 'tv-angle-tea', 'tv-living-room'],
            ],
            [
                'slug' => 'lg-43-uhd-4k-smart-tv', 'name' => 'LG 43" UHD 4K Smart TV', 'brand' => 'LG', 'model' => '43UT8050',
                'size' => 43, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Led, 'platform' => SmartPlatform::WebOs, 'hz' => 60,
                'price' => 52900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'Everyday 4K TV with α5 AI processor, webOS and Magic Remote compatibility.',
                'description' => "A compact 4K TV with LG's α5 AI processor for clean upscaling and clear dialogue.\n\nwebOS includes all major streaming apps, and the TV supports AirPlay 2 and screen mirroring from Android phones.",
                'highlights' => ['α5 Gen7 AI processor', 'HDR10 Pro', 'Filmmaker Mode', 'AirPlay 2 and screen share'],
                'hdr' => 'HDR10 Pro, HLG', 'audio' => '20 W 2 ch, AI Sound', 'ports' => $standardPorts, 'voice' => 'LG ThinQ AI', 'warranty' => '2 years',
                'images' => ['tv-compact-balloons', 'tv-living-room'],
            ],
            [
                'slug' => 'lg-75-qned-mini-led-4k-smart-tv', 'name' => 'LG 75" QNED Mini LED 4K Smart TV', 'brand' => 'LG', 'model' => '75QNED86',
                'size' => 75, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::MiniLed, 'platform' => SmartPlatform::WebOs, 'hz' => 120,
                'price' => 289900, 'stock' => StockStatus::OnOrder, 'featured' => false,
                'summary' => 'Quantum Dot NanoCell colour with precise Mini LED dimming on a 75-inch screen.',
                'description' => "QNED combines Quantum Dot and NanoCell layers for pure, rich colour, while Mini LED local dimming keeps contrast high.\n\nA strong choice for conference rooms and large living spaces. Delivery is typically 2 to 3 weeks.",
                'highlights' => ['Quantum Dot NanoCell colour', 'Mini LED local dimming', '120 Hz with VRR', 'Ideal for meeting rooms'],
                'hdr' => 'Dolby Vision, HDR10 Pro', 'audio' => '40 W 2.2 ch, Dolby Atmos', 'ports' => $premiumPorts, 'voice' => 'LG ThinQ AI, Alexa', 'warranty' => '2 years',
                'images' => ['tv-front-ocean', 'tv-boardroom'],
            ],
            [
                'slug' => 'sony-55-bravia-4k-google-tv', 'name' => 'Sony 55" BRAVIA 4K Google TV', 'brand' => 'Sony', 'model' => 'K-55S30',
                'size' => 55, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Led, 'platform' => SmartPlatform::GoogleTv, 'hz' => 60,
                'price' => 119900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'Natural, lifelike 4K HDR picture with Google TV and hands-free Google Assistant.',
                'description' => "Sony's 4K HDR Processor X1 renders natural textures and skin tones, with Triluminos Pro for a wider range of colour.\n\nGoogle TV brings together apps and recommendations, and Chromecast is built in.",
                'highlights' => ['4K HDR Processor X1', 'Triluminos Pro colour', 'Google TV with Chromecast built in', 'Dolby Vision and Dolby Atmos'],
                'hdr' => 'Dolby Vision, HDR10, HLG', 'audio' => '20 W, Dolby Atmos', 'ports' => $standardPorts, 'voice' => 'Google Assistant', 'warranty' => '2 years',
                'images' => ['tv-angle-tea', 'tv-front-mountains', 'tv-living-room'],
            ],
            [
                'slug' => 'sony-65-bravia-oled-4k-google-tv', 'name' => 'Sony 65" BRAVIA OLED 4K Google TV', 'brand' => 'Sony', 'model' => 'K-65XR80',
                'size' => 65, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Oled, 'platform' => SmartPlatform::GoogleTv, 'hz' => 120,
                'price' => null, 'stock' => StockStatus::OnOrder, 'featured' => false,
                'summary' => 'Cognitive Processor XR and OLED contrast with Acoustic Surface Audio+ for a true cinema feel.',
                'description' => "The Cognitive Processor XR analyses each scene like the human eye, while the OLED panel delivers perfect blacks.\n\nSound comes from the screen itself through Acoustic Surface Audio+, so dialogue appears exactly where the actor is.",
                'highlights' => ['Cognitive Processor XR', 'XR OLED Contrast Pro', 'Acoustic Surface Audio+', 'Perfect for PlayStation 5'],
                'hdr' => 'Dolby Vision, HDR10, HLG', 'audio' => '50 W, Acoustic Surface Audio+', 'ports' => $premiumPorts, 'voice' => 'Google Assistant', 'warranty' => '2 years',
                'images' => ['tv-oled-abstract', 'tv-living-room'],
            ],
            [
                'slug' => 'tcl-32-hd-android-tv', 'name' => 'TCL 32" HD Android Smart TV', 'brand' => 'TCL', 'model' => '32S5400A',
                'size' => 32, 'resolution' => TvResolution::Hd, 'panel' => PanelType::Led, 'platform' => SmartPlatform::AndroidTv, 'hz' => 60,
                'price' => 24900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'Affordable HD smart TV for bedrooms, reception areas, hotel rooms and kitchens.',
                'description' => "A compact Android TV with Google Play Store access, ideal for bedrooms, hostels and hotel rooms.\n\nVolume pricing is available for hotels, hospitals and offices ordering five or more units.",
                'highlights' => ['Android TV with Google Play', 'Chromecast built in', 'Bezel-less design', 'Bulk pricing for hotels and offices'],
                'hdr' => 'HDR10', 'audio' => '16 W, Dolby Audio', 'ports' => '2 × HDMI, 1 × USB, Wi-Fi, Ethernet', 'voice' => 'Google Assistant', 'warranty' => '1 year',
                'images' => ['tv-compact-balloons', 'tv-angle-tea'],
            ],
            [
                'slug' => 'tcl-50-qled-4k-google-tv', 'name' => 'TCL 50" QLED 4K Google TV', 'brand' => 'TCL', 'model' => '50C655',
                'size' => 50, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Qled, 'platform' => SmartPlatform::GoogleTv, 'hz' => 60,
                'price' => 64900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'QLED colour and Dolby Vision at an accessible price, with Google TV built in.',
                'description' => "Quantum Dot colour and Dolby Vision HDR bring a premium picture to a mid-size screen.\n\nGoogle TV, hands-free voice control and a metal unibody design make it one of our best-value 4K TVs.",
                'highlights' => ['QLED Quantum Dot colour', 'Dolby Vision, HDR10+', 'Google TV, hands-free voice', 'Metal unibody design'],
                'hdr' => 'Dolby Vision, HDR10+, HLG', 'audio' => '20 W, Dolby Atmos', 'ports' => $standardPorts, 'voice' => 'Google Assistant', 'warranty' => '2 years',
                'images' => ['tv-front-mountains', 'tv-angle-tea', 'tv-living-room'],
            ],
            [
                'slug' => 'tcl-85-mini-led-4k-google-tv', 'name' => 'TCL 85" Mini LED 4K Google TV', 'brand' => 'TCL', 'model' => '85C855',
                'size' => 85, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::MiniLed, 'platform' => SmartPlatform::GoogleTv, 'hz' => 144,
                'price' => null, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'Huge 85-inch Mini LED screen with 144 Hz, ideal for boardrooms, lobbies and home theatres.',
                'description' => "Over a thousand local dimming zones and up to 2,000 nits peak brightness make this TV easy to watch in any room.\n\nAsk us about floor stands, wall mounting and video-conferencing kits for boardrooms.",
                'highlights' => ['Mini LED with 1,000+ dimming zones', '2,000 nits peak brightness', '144 Hz VRR gaming', 'Onkyo 2.1 channel audio'],
                'hdr' => 'Dolby Vision IQ, HDR10+', 'audio' => '60 W 2.1 ch, Onkyo', 'ports' => $premiumPorts, 'voice' => 'Google Assistant', 'warranty' => '2 years',
                'images' => ['tv-front-ocean', 'tv-boardroom'],
            ],
            [
                'slug' => 'hisense-43-full-hd-vidaa-smart-tv', 'name' => 'Hisense 43" Full HD VIDAA Smart TV', 'brand' => 'Hisense', 'model' => '43A4N',
                'size' => 43, 'resolution' => TvResolution::FullHd, 'panel' => PanelType::Led, 'platform' => SmartPlatform::Vidaa, 'hz' => 60,
                'price' => 36900, 'stock' => StockStatus::LowStock, 'featured' => false,
                'summary' => 'Fast, simple Full HD smart TV with VIDAA and a remote with dedicated app buttons.',
                'description' => "A straightforward Full HD TV with VIDAA, one of the fastest smart TV systems, and dedicated Netflix and YouTube buttons.\n\nA popular choice for offices, waiting rooms and second rooms.",
                'highlights' => ['Full HD with Natural Colour Enhancer', 'Quick-start VIDAA OS', 'Dolby Audio', 'Game mode with low latency'],
                'hdr' => 'HDR10, HLG', 'audio' => '16 W, Dolby Audio', 'ports' => '2 × HDMI, 2 × USB, Wi-Fi, Ethernet', 'voice' => 'VIDAA Voice, Alexa', 'warranty' => '2 years',
                'images' => ['tv-compact-balloons', 'tv-living-room'],
            ],
            [
                'slug' => 'hisense-65-qled-4k-vidaa-smart-tv', 'name' => 'Hisense 65" QLED 4K VIDAA Smart TV', 'brand' => 'Hisense', 'model' => '65E7N',
                'size' => 65, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Qled, 'platform' => SmartPlatform::Vidaa, 'hz' => 60,
                'price' => 119900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'Large 65-inch QLED with Dolby Vision and Game Mode Pro at an outstanding price.',
                'description' => "Quantum Dot colour on a big 65-inch screen, with Dolby Vision and Dolby Atmos for an immersive home cinema.\n\nGame Mode Pro with ALLM and VRR keeps console gaming smooth and responsive.",
                'highlights' => ['Quantum Dot colour', 'Dolby Vision and Dolby Atmos', 'Game Mode Pro (ALLM, VRR)', 'Thin bezel-less design'],
                'hdr' => 'Dolby Vision, HDR10+, HLG', 'audio' => '20 W, Dolby Atmos', 'ports' => $standardPorts, 'voice' => 'VIDAA Voice, Alexa', 'warranty' => '2 years',
                'images' => ['tv-angle-tea', 'tv-front-ocean', 'tv-living-room'],
            ],
            [
                'slug' => 'xiaomi-32-hd-google-tv', 'name' => 'Xiaomi 32" HD Google TV', 'brand' => 'Xiaomi', 'model' => 'L32MA-AIN',
                'size' => 32, 'resolution' => TvResolution::Hd, 'panel' => PanelType::Led, 'platform' => SmartPlatform::GoogleTv, 'hz' => 60,
                'price' => 22900, 'stock' => StockStatus::OutOfStock, 'featured' => false,
                'summary' => 'Entry-level Google TV with Chromecast built in and a slim metal-finish frame.',
                'description' => "A slim 32-inch Google TV with Vivid Picture Engine and Chromecast built in.\n\nCurrently out of stock. Send us an enquiry and we will tell you as soon as the next shipment arrives.",
                'highlights' => ['Google TV with Chromecast', 'Vivid Picture Engine', 'Dolby Audio, DTS-HD', 'Slim metal-finish frame'],
                'hdr' => 'HDR10', 'audio' => '20 W, Dolby Audio', 'ports' => '2 × HDMI, 2 × USB, Wi-Fi, Bluetooth', 'voice' => 'Google Assistant', 'warranty' => '1 year',
                'images' => ['tv-compact-balloons'],
            ],
            [
                'slug' => 'xiaomi-55-qled-4k-google-tv', 'name' => 'Xiaomi 55" QLED 4K Google TV', 'brand' => 'Xiaomi', 'model' => 'L55MA-SIN',
                'size' => 55, 'resolution' => TvResolution::Uhd4k, 'panel' => PanelType::Qled, 'platform' => SmartPlatform::GoogleTv, 'hz' => 60,
                'price' => 74900, 'stock' => StockStatus::InStock, 'featured' => false,
                'summary' => 'QLED 4K with Dolby Vision IQ and a bezel-less metal design at a great price.',
                'description' => "Quantum Dot colour, Dolby Vision IQ and MEMC motion smoothing in a sleek bezel-less metal design.\n\nGoogle TV with Chromecast and hands-free Google Assistant make everyday streaming effortless.",
                'highlights' => ['QLED with 94% DCI-P3 colour', 'Dolby Vision IQ', 'MEMC motion smoothing', 'Hands-free Google Assistant'],
                'hdr' => 'Dolby Vision IQ, HDR10+', 'audio' => '30 W, Dolby Audio, DTS:X', 'ports' => $standardPorts, 'voice' => 'Google Assistant', 'warranty' => '2 years',
                'images' => ['tv-front-mountains', 'tv-angle-tea'],
            ],
        ];
    }

    /**
     * @return list<array{category: string, name: string, price: int|null, price_note: string|null, featured: bool, summary: string, description: string, highlights: list<string>, specifications: array<string, string>, image: string}>
     */
    private function services(): array
    {
        return [
            [
                'category' => 'software-development', 'name' => 'Custom Business Software', 'price' => null, 'price_note' => 'Fixed quotation after a free requirements session', 'featured' => true,
                'summary' => 'Inventory, billing, HR or ERP software built around how your business actually works.',
                'description' => "We design and build web-based business software that replaces spreadsheets and paper: inventory, sales and billing, HR and payroll, or a complete ERP.\n\nEvery project starts with a free requirements session at your office, followed by a fixed quotation and a clear delivery plan.",
                'highlights' => ['IRD-compliant billing available', 'Works on desktop, tablet and mobile', 'Training and handover included', 'Ongoing support plans'],
                'specifications' => ['Delivery' => '6 to 16 weeks depending on scope', 'Technology' => 'Laravel, MySQL, modern web front end', 'Hosting' => 'Your server or managed hosting in Nepal', 'Support' => '3 months free, then optional annual plan'],
                'image' => 'software-dashboard',
            ],
            [
                'category' => 'software-development', 'name' => 'Mobile App Development', 'price' => null, 'price_note' => 'Fixed quotation after a free requirements session', 'featured' => false,
                'summary' => 'Android and iOS apps for customers, staff or field teams, with an admin panel to manage content.',
                'description' => "From customer ordering apps to field-staff tools, we build fast and reliable apps for Android and iOS from a single codebase.\n\nWe handle design, development, Play Store and App Store publishing, and long-term maintenance.",
                'highlights' => ['Android and iOS from one codebase', 'eSewa and Khalti integration', 'Admin panel included', 'Store publishing handled for you'],
                'specifications' => ['Delivery' => '8 to 14 weeks', 'Platforms' => 'Android, iOS', 'Payments' => 'eSewa, Khalti, Fonepay', 'Support' => '3 months free, then optional annual plan'],
                'image' => 'mobile-app',
            ],
            [
                'category' => 'website-packages', 'name' => 'Starter Website', 'price' => 25000, 'price_note' => 'One-time fee, hosting billed separately', 'featured' => false,
                'summary' => 'A fast, mobile-friendly 5-page website with contact form, hosting setup and SSL.',
                'description' => "Everything a small business needs to look professional online: a clean 5-page website, contact form, Google Maps and SSL.\n\nWe set up hosting and your domain email, and your site is live in about two weeks.",
                'highlights' => ['Up to 5 pages', 'Mobile-friendly and fast', 'Contact form and Google Maps', 'Free SSL certificate'],
                'specifications' => ['Delivery' => 'About 2 weeks', 'Pages' => 'Up to 5', 'Revisions' => '2 rounds', 'Support' => '1 month free'],
                'image' => 'website-devices',
            ],
            [
                'category' => 'website-packages', 'name' => 'Business Website', 'price' => 60000, 'price_note' => 'One-time fee, hosting billed separately', 'featured' => true,
                'summary' => 'Up to 15 pages, content management, SEO setup, Google Maps and analytics integration.',
                'description' => "A complete company website you can update yourself, with search engine optimisation and analytics configured from day one.\n\nIdeal for manufacturers, consultancies, schools and hospitals that need a credible online presence.",
                'highlights' => ['Up to 15 pages', 'Easy content management', 'On-page SEO and Google Analytics', 'Bilingual (English and Nepali) option'],
                'specifications' => ['Delivery' => '3 to 5 weeks', 'Pages' => 'Up to 15', 'Revisions' => '3 rounds', 'Support' => '3 months free'],
                'image' => 'website-devices',
            ],
            [
                'category' => 'website-packages', 'name' => 'E-commerce Website', 'price' => null, 'price_note' => 'Quoted on catalogue size and integrations', 'featured' => false,
                'summary' => 'Online store with product catalogue, order management and local payment integration.',
                'description' => "Sell online with a fast store, product filters, order management and local payment gateways.\n\nWe integrate delivery partners and train your team to manage products and orders.",
                'highlights' => ['Unlimited products and categories', 'eSewa, Khalti and cash on delivery', 'Order and stock management', 'Delivery partner integration'],
                'specifications' => ['Delivery' => '6 to 10 weeks', 'Payments' => 'eSewa, Khalti, Fonepay, COD', 'Training' => 'Included', 'Support' => '3 months free'],
                'image' => 'website-devices',
            ],
            [
                'category' => 'iso-document-kits', 'name' => 'ISO 9001 Documentation Kit', 'price' => 15000, 'price_note' => 'Editable Word and Excel files', 'featured' => false,
                'summary' => 'Editable quality manual, procedures, forms and audit checklists, ready to adapt to your organisation.',
                'description' => "A complete, editable set of ISO 9001:2015 documents written for Nepali organisations.\n\nIncludes the quality manual, mandatory procedures, forms, internal audit checklists and a gap-assessment tool.",
                'highlights' => ['Quality manual and policy', 'All mandatory procedures', 'Internal audit checklists', 'One hour of consultant guidance'],
                'specifications' => ['Format' => 'Microsoft Word and Excel', 'Standard' => 'ISO 9001:2015', 'Delivery' => 'By email within one working day'],
                'image' => 'iso-document-kit',
            ],
            [
                'category' => 'iso-document-kits', 'name' => 'ISO 14001 Documentation Kit', 'price' => 15000, 'price_note' => 'Editable Word and Excel files', 'featured' => false,
                'summary' => 'Environmental policy, aspects register, procedures and records templates aligned with ISO 14001:2015.',
                'description' => "Everything needed to document an environmental management system, from policy to legal register.\n\nTemplates are pre-filled with practical examples so your team can adapt them quickly.",
                'highlights' => ['Aspects and impacts register', 'Legal requirements register', 'Emergency preparedness procedures', 'One hour of consultant guidance'],
                'specifications' => ['Format' => 'Microsoft Word and Excel', 'Standard' => 'ISO 14001:2015', 'Delivery' => 'By email within one working day'],
                'image' => 'iso-document-kit',
            ],
            [
                'category' => 'iso-document-kits', 'name' => 'Integrated Management System Kit', 'price' => 35000, 'price_note' => 'Editable Word and Excel files', 'featured' => false,
                'summary' => 'Combined ISO 9001, 14001 and 45001 documentation for organisations certifying multiple standards.',
                'description' => "One integrated set of documents covering quality, environment and occupational health and safety.\n\nAvoid duplicated procedures and audit all three standards together.",
                'highlights' => ['Covers ISO 9001, 14001 and 45001', 'Single integrated manual', 'Combined risk register', 'Two hours of consultant guidance'],
                'specifications' => ['Format' => 'Microsoft Word and Excel', 'Standards' => 'ISO 9001, ISO 14001, ISO 45001', 'Delivery' => 'By email within one working day'],
                'image' => 'iso-document-kit',
            ],
        ];
    }

    /**
     * Replaces the placeholder companies from the first content draft with real clients. The real
     * clients are added once; afterwards the list is owned by the admin panel.
     */
    private function seedClients(): void
    {
        Client::query()->whereIn('name', self::SAMPLE_CLIENT_NAMES)->delete();

        // [name, logo in seeders/images/clients, industry, website]. The round badges are too small to
        // read inside a logo strip, so the name is always printed next to them.
        $clients = [
            ['Devdaha English Boarding High School', 'devdaha-english-boarding-high-school', 'Education', 'https://devdahaebss.edu.np'],
            ['Divya Kunj Academy', 'divya-kunj-academy', 'Education', null],
            ['Little Garden School', 'little-garden-school', 'Education', null],
            ['Lumbini Aawasiya Madhyamik Vidhyalaya', 'lumbini-aawasiya-madhyamik-vidhyalaya', 'Education', 'https://lumbinischool.edu.np'],
            ['Maria Montessori', 'maria-montessori', 'Education', null],
            ['Nepal Green Valley Secondary English Boarding School', 'nepal-green-valley', 'Education', null],
            ['NextWave', 'nextwave', null, null],
            ['South Asian Scholars Academy Secondary School', 'south-asian-scholars-academy', 'Education', 'https://sasa.edu.np'],
            ['Srijana Secondary School', 'srijana-secondary-school', 'Education', 'https://srijana.edu.np'],
            ['Swostik Child Care & Montessori School', 'swostik-child-care-montessori-school', 'Education', null],
        ];

        if (Client::query()->whereIn('name', array_column($clients, 0))->exists()) {
            return;
        }

        foreach ($clients as $index => [$name, $logo, $industry, $website]) {
            Client::query()->create([
                'name' => $name,
                'logo_path' => $this->publishImage('clients', $logo),
                'logo_has_name' => false,
                'website' => $website,
                'industry' => $industry,
                'show_on_home' => true,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    private function seedHeroSlides(): void
    {
        $slides = [
            [
                'eyebrow' => 'ISO 21001 certification',
                'title' => 'ISO 21001 for schools and colleges',
                'subtitle' => 'The international standard for educational organisations. Put learners first, run your school to a clear plan and show parents a school they can trust.',
                'image' => ['hero', 'iso-21001-school'],
                'image_on_right' => true,
                'primary' => ['Get an ISO 21001 quote', route('iso-requests.create', ['standard' => 'iso-21001'], absolute: false)],
                'secondary' => ['About ISO 21001', route('iso.show', ['standard' => 'iso-21001'], absolute: false)],
            ],
            [
                'eyebrow' => 'ISO certification in Nepal',
                'title' => 'Certification that opens doors',
                'subtitle' => 'ISO 21001 for schools and colleges, ISO 9001 for every organisation, and ISO 14001, 45001, 27001 and 22000 audits, with a fixed fee and one contact person.',
                'image' => ['hero', 'iso-certificate'],
                'image_on_right' => false,
                'primary' => ['Get a free quote', route('iso-requests.create', absolute: false)],
                'secondary' => ['Explore standards', route('iso.index', absolute: false)],
            ],
            [
                'eyebrow' => 'ISO 9001 certification',
                'title' => 'ISO 9001 for your business',
                'subtitle' => 'Quality management certification that helps you win tenders, earn customer trust and run every process the same reliable way.',
                'image' => ['gallery', 'certificate-stamp'],
                'image_on_right' => true,
                'primary' => ['Get an ISO 9001 quote', route('iso-requests.create', ['standard' => 'iso-9001'], absolute: false)],
                'secondary' => ['About ISO 9001', route('iso.show', ['standard' => 'iso-9001'], absolute: false)],
            ],
            [
                'eyebrow' => 'Software development',
                'title' => 'Software built around your business',
                'subtitle' => 'Billing and stock software, school and hospital systems, and mobile apps, built and supported by one local team.',
                'image' => ['hero', 'software-team'],
                'image_on_right' => false,
                'primary' => ['Explore software', route('products.index', ['category' => 'software-development'], absolute: false)],
                'secondary' => ['Talk to us', route('contact', ['service' => 'software_development'], absolute: false)],
            ],
        ];

        foreach ($slides as $index => $slide) {
            HeroSlide::query()->create([
                'title' => $slide['title'],
                'eyebrow' => $slide['eyebrow'],
                'subtitle' => $slide['subtitle'],
                'image_path' => $this->publishImage($slide['image'][0], $slide['image'][1], 'hero-slides'),
                'image_on_right' => $slide['image_on_right'],
                'primary_label' => $slide['primary'][0],
                'primary_url' => $slide['primary'][1],
                'secondary_label' => $slide['secondary'][0],
                'secondary_url' => $slide['secondary'][1],
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    private function seedServices(): void
    {
        $services = [
            ['ISO certification', 'ISO 21001 for schools and colleges and ISO 9001 for every organisation, plus other ISO standards.', 'iso-audit', route('iso.index', absolute: false)],
            ['Software development', 'Billing, stock and business software made for how you work.', 'software-dashboard', route('products.index', ['category' => 'software-development'], absolute: false)],
            ['Website design', 'A professional website for your business, set up and looked after by us.', 'website-devices', route('products.index', ['category' => 'website-packages'], absolute: false)],
            ['ISO document kits', 'Ready-made policies, procedures and forms to prepare for your ISO audit.', 'iso-document-kit', route('products.index', ['category' => 'iso-document-kits'], absolute: false)],
        ];

        foreach ($services as $index => [$title, $summary, $image, $url]) {
            Service::query()->create([
                'title' => $title,
                'summary' => $summary,
                'image_path' => $this->publishImage('products', $image, 'services'),
                'link_label' => 'Explore more',
                'link_url' => $url,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    private function seedFeatures(): void
    {
        $features = [
            [FeatureGroup::Software, 'squares', 'Stock & sales software', 'Know what you have in stock, what sold today and what to reorder, from any branch.'],
            [FeatureGroup::Software, 'banknotes', 'Billing & VAT', 'Print bills in seconds and get VAT reports ready for the tax office automatically.'],
            [FeatureGroup::Software, 'device-phone', 'Mobile apps', 'Your own app on Android and iPhone, so customers can order or book from their phone.'],
            [FeatureGroup::Software, 'chart', 'Business reports', 'See daily sales, expenses and profit on your phone, in simple charts.'],
            [FeatureGroup::Software, 'bolt', 'Online payments', 'Accept eSewa, Khalti, Fonepay and bank payments directly in your software.'],
            [FeatureGroup::Software, 'cloud', 'Safe backups', 'Your data is backed up every day, so nothing is lost if a computer breaks.'],
            [FeatureGroup::Web, 'paint-brush', 'Designed for your brand', 'A website that looks like your business, with your logo, colours and photos.'],
            [FeatureGroup::Web, 'device-phone', 'Works on every phone', 'Looks great and loads fast on mobiles, tablets and computers.'],
            [FeatureGroup::Web, 'search', 'Found on Google', 'We set up your site so customers can find you when they search online.'],
            [FeatureGroup::Web, 'cart', 'Sell online', 'Show your products, take orders and get paid through eSewa, Khalti or bank transfer.'],
            [FeatureGroup::Web, 'document', 'Update it yourself', 'Change text, prices and photos yourself, no technical knowledge needed.'],
            [FeatureGroup::Web, 'lock', 'Hosting & security included', 'We keep your website online, secure and backed up, so you don\'t have to.'],
        ];

        foreach ($features as $index => [$group, $icon, $title, $description]) {
            Feature::query()->create([
                'group' => $group,
                'icon' => $icon,
                'title' => $title,
                'description' => $description,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    private function seedGallery(): void
    {
        // [file in seeders/images/gallery, description shown as the photo's alt text]
        $photos = [
            ['event-mou-basgadhi-united-public-school', 'MoU signed with Basgadhi United Public School, Bardiya'],
            ['event-teachers-workshop-divya-kunj-academy', 'Teachers’ workshop on teaching inspection guidelines at Divya Kunj Academy, Tulsipur, Dang'],
            ['event-iso-21001-training-lumbini-awasiya', 'ISO 21001:2018 teaching guidelines training at Lumbini Awasiya Madhyamik Vidyalaya'],
            ['event-iso-21001-training-shree-narayani', 'ISO 21001:2018 teaching guidelines training at Shree Narayani English Secondary Boarding School, Nawalpur'],
            ['event-workshop-opening-divya-kunj-academy', 'Opening the teachers’ workshop at Divya Kunj Academy, Dang'],
            ['event-school-signage-workshop', 'Workshop on school signage and informative indicators'],
            ['event-agreement-signing-partner-school', 'Signing an agreement with a partner school'],
            ['event-iso-21001-training-talk', 'Speaking at an ISO 21001:2018 teaching guidelines training'],
            ['event-iso-document-review', 'Reviewing a school’s ISO documentation'],
            ['event-parenting-programme-welcome', 'Welcoming guests to a parenting programme'],
        ];

        GalleryImage::query()->whereIn('image_path', self::SAMPLE_GALLERY_PATHS)->update(['is_active' => false]);
        GalleryImage::query()->increment('sort_order', count($photos));

        foreach ($photos as $index => [$name, $title]) {
            $path = $this->publishImage('gallery', $name);

            if ($path === null) {
                continue;
            }

            GalleryImage::query()->create([
                'title' => $title,
                'image_path' => $path,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    /**
     * Replaces the placeholder people from the first content draft with the real team. The real team
     * is added once; afterwards the list is owned by the admin panel.
     */
    private function seedTeam(): void
    {
        TeamMember::query()->whereIn('name', self::SAMPLE_TEAM_NAMES)->delete();

        // [name, position, photo in seeders/images/team, short description, message to clients]
        $team = [
            [
                'Surya KC',
                'Lead Auditor | Managing Director – GCNPL',
                'surya-kc',
                'As Lead Auditor and Managing Director of GCNPL, he supports Nepalese businesses in achieving ISO certifications that meet global standards. He sees certification as a way to enhance quality and trust and to open doors to international opportunities, and guides organisations towards sustainable growth through effective compliance and continual improvement.',
                'At GCNPL Pvt. Ltd, we are proud to support Nepalese businesses in achieving ISO certifications that meet global standards. ISO certification not only enhances quality and trust but also opens doors to international opportunities. We remain committed to guiding organizations towards sustainable growth through effective compliance and continual improvement.',
            ],
            [
                'Ishor Gaire',
                'Trainer | Psycho-Social Counsellor | Leadership Coach | Transformation Specialist',
                'ishor-gaire',
                'He holds a Master of Business Studies (MBS) and is a psycho-social counsellor and a Nonviolent Communication and Jeevan Vigyan trainer. He helps people and organisations grow through leadership and self-development, emotional intelligence, psycho-social wellbeing, life skills, parenting, and student and teacher development. His sessions are interactive, practical and experiential, building self-awareness, healthier relationships and effective leadership.',
                null,
            ],
            [
                'Narayan Prasad Dawadi',
                'M.Ed. in English | Senior Trainer | ISO 9001 & ISO 21001 Expert',
                'narayan-prasad-dawadi',
                'A Senior Trainer with more than 15 years in training and professional development, including over 5 years of ISO certification and implementation work in Nepal. He specialises in ISO 9001 quality management and ISO 21001 for educational organisations, helping schools and organisations build effective management systems, prepare for certification and keep improving.',
                null,
            ],
            [
                'Rabin Rana Magar',
                'Internal Auditor – ISO 9001',
                'rabin-rana-magar',
                'As an ISO 9001 Internal Auditor at GCNPL, he helps organisations identify gaps, reduce risks and align their processes with international standards. He sees internal audits as more than a compliance tool: they are a catalyst for quality, consistency and continuous improvement, building systems that support long-term success and global credibility.',
                'At GCNPL, we believe that internal audits are more than just a compliance tool—they are a catalyst for quality, consistency, and continuous improvement. As an ISO Internal Auditor, my role is to help organizations identify gaps, reduce risks, and align their processes with international standards. Together, we build systems that support long-term success and global credibility.',
            ],
        ];

        if (TeamMember::query()->whereIn('name', array_column($team, 0))->exists()) {
            return;
        }

        foreach ($team as $index => [$name, $role, $photo, $bio, $message]) {
            TeamMember::query()->create([
                'name' => $name,
                'role' => $role,
                'photo_path' => $this->publishImage('team', $photo),
                'bio' => $bio,
                'message' => $message,
                'show_on_home' => true,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    /**
     * Copies a bundled sample image to the public disk (once) and returns its storage path.
     */
    private function publishImage(string $folder, string $name, ?string $targetFolder = null): ?string
    {
        foreach (['webp', 'jpg', 'png', 'svg'] as $extension) {
            $source = database_path("seeders/images/{$folder}/{$name}.{$extension}");

            if (! is_file($source)) {
                continue;
            }

            $path = ($targetFolder ?? $folder)."/{$name}.{$extension}";
            $disk = Storage::disk('public');

            if (! $disk->exists($path)) {
                $contents = file_get_contents($source);

                if ($contents === false || ! $disk->put($path, $contents)) {
                    return null;
                }
            }

            return $path;
        }

        return null;
    }
}
