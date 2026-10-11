<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\WebsiteVisits;
use App\Filament\Widgets\RequestsOverview;
use App\Filament\Widgets\TopPages;
use App\Filament\Widgets\TopProducts;
use App\Filament\Widgets\TopReferrers;
use App\Filament\Widgets\VisitorDevices;
use App\Filament\Widgets\VisitsChart;
use App\Filament\Widgets\VisitStatsOverview;
use App\Models\IsoRequest;
use App\Models\PageView;
use App\Models\Product;
use App\Models\User;
use App\Support\VisitStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteVisitsTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private const COMPUTER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_visit_to_a_public_page_is_counted_without_storing_the_ip_address(): void
    {
        $this->withHeaders(['User-Agent' => self::PHONE, 'Referer' => 'https://www.google.com/search?q=iso+nepal'])
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->get(route('contact'))
            ->assertOk();

        $view = PageView::query()->sole();

        $this->assertSame('/contact', $view->path);
        $this->assertSame('mobile', $view->device);
        $this->assertSame('google.com', $view->referrer_host);
        $this->assertSame(now(config('site.timezone'))->toDateString(), substr($view->viewed_on, 0, 10));
        $this->assertSame(64, strlen($view->visitor));
        $this->assertStringNotContainsString('203.0.113.7', json_encode(PageView::query()->first()?->getAttributes()) ?: '');
    }

    public function test_the_same_visitor_is_one_visitor_however_many_pages_they_open(): void
    {
        $this->withHeaders(['User-Agent' => self::COMPUTER])->get(route('home'));
        $this->withHeaders(['User-Agent' => self::COMPUTER])->get(route('contact'));
        $this->withHeaders(['User-Agent' => self::PHONE])->get(route('home'));

        $totals = (new VisitStats(7))->totals();

        $this->assertSame(3, $totals['views']);
        $this->assertSame(2, $totals['visitors']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function botAgents(): array
    {
        return [
            'googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'],
            'bing' => ['Mozilla/5.0 (compatible; bingbot/2.0)'],
            'facebook preview' => ['facebookexternalhit/1.1'],
            'curl' => ['curl/8.4.0'],
            'uptime monitor' => ['UptimeRobot/2.0'],
            'empty' => [''],
        ];
    }

    #[DataProvider('botAgents')]
    public function test_bots_and_scripts_are_not_counted(string $agent): void
    {
        $this->withHeaders(['User-Agent' => $agent])->get(route('home'))->assertOk();

        $this->assertSame(0, PageView::query()->count());
    }

    public function test_prefetches_errors_and_non_page_responses_are_not_counted(): void
    {
        $this->withHeaders(['User-Agent' => self::COMPUTER, 'Sec-Purpose' => 'prefetch'])->get(route('home'));
        $this->withHeaders(['User-Agent' => self::COMPUTER])->get('/products/does-not-exist')->assertNotFound();
        $this->withHeaders(['User-Agent' => self::COMPUTER])->get(route('sitemap'))->assertOk();

        $this->assertSame(0, PageView::query()->count());
    }

    public function test_staff_browsing_the_website_are_not_counted(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->withHeaders(['User-Agent' => self::COMPUTER])
            ->get(route('home'))
            ->assertOk();

        $this->assertSame(0, PageView::query()->count());
    }

    public function test_links_between_our_own_pages_are_not_listed_as_referrers(): void
    {
        $this->withHeaders(['User-Agent' => self::COMPUTER, 'Referer' => url('/team')])->get(route('home'));

        $this->assertNull(PageView::query()->sole()->referrer_host);
    }

    public function test_old_statistics_are_deleted_by_the_daily_scheduler(): void
    {
        $old = PageView::query()->create(['viewed_on' => now()->subDays(500)->toDateString(), 'path' => '/', 'visitor' => str_repeat('a', 64), 'device' => 'desktop']);
        $recent = PageView::query()->create(['viewed_on' => now()->subDays(10)->toDateString(), 'path' => '/', 'visitor' => str_repeat('b', 64), 'device' => 'desktop']);

        Artisan::call('model:prune', ['--model' => [PageView::class]]);

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_statistics_rank_pages_products_referrers_and_devices(): void
    {
        $product = Product::factory()->create(['name' => 'LG OLED 65', 'slug' => 'lg-oled-65']);
        $today = now(config('site.timezone'))->toDateString();
        $rows = [
            ['/', 'v1', 'google.com', 'mobile'],
            ['/', 'v2', null, 'desktop'],
            ['/products/lg-oled-65', 'v1', null, 'mobile'],
            ['/products/lg-oled-65/order', 'v1', null, 'mobile'],
            ['/contact', 'v3', 'facebook.com', 'tablet'],
        ];

        foreach ($rows as [$path, $visitor, $referrer, $device]) {
            PageView::query()->create(['viewed_on' => $today, 'path' => $path, 'visitor' => str_pad($visitor, 64, '0'), 'referrer_host' => $referrer, 'device' => $device]);
        }

        $stats = new VisitStats(30);

        $this->assertSame(['label' => 'Home page', 'value' => 2, 'url' => url('/')], $stats->topPages()[0]);
        $this->assertSame([['label' => 'LG OLED 65', 'value' => 1, 'url' => url('/products/lg-oled-65')]], $stats->topProducts());
        $this->assertEqualsCanonicalizing([['label' => 'google.com', 'value' => 1], ['label' => 'facebook.com', 'value' => 1]], $stats->referrers());
        $this->assertSame(['Computer' => 1, 'Phone' => 1, 'Tablet' => 1], $stats->devices());
        $this->assertCount(30, $stats->daily());
        $this->assertSame(['views' => 5, 'visitors' => 3], $stats->daily()[$today]);
        $this->assertSame($product->name, $stats->topProducts()[0]['label']);
    }

    public function test_admin_dashboard_shows_requests_and_visits(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Sarika Shrestha']));
        IsoRequest::query()->create(['company_name' => 'A', 'contact_name' => 'B', 'email' => 'b@example.com', 'phone' => '1']);
        IsoRequest::query()->create(['company_name' => 'C', 'contact_name' => 'D', 'email' => 'd@example.com', 'phone' => '1', 'status' => SubmissionStatus::Completed]);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Sarika')
            ->assertSee('Quotation requests')
            ->assertSee('Website visits');

        Livewire::test(RequestsOverview::class)->assertOk()->assertSee('1 new')->assertSee('Visitors today');
        Livewire::test(VisitsChart::class)->assertOk();
        Livewire::test(Dashboard::class)->assertOk();
    }

    public function test_website_visits_page_and_widgets_render_for_each_period(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        PageView::query()->create(['viewed_on' => now(config('site.timezone'))->toDateString(), 'path' => '/team', 'visitor' => str_repeat('c', 64), 'referrer_host' => 'linkedin.com', 'device' => 'desktop']);

        $this->get('/admin/visits')->assertOk()->assertSee('Website visits');

        foreach (array_keys(VisitStats::PERIODS) as $days) {
            $filters = ['period' => $days];

            Livewire::test(VisitStatsOverview::class, ['pageFilters' => $filters])->assertOk()->assertSee('Visitors');
            Livewire::test(VisitsChart::class, ['pageFilters' => $filters])->assertOk();
            Livewire::test(TopPages::class, ['pageFilters' => $filters])->assertOk()->assertSee('/team');
            Livewire::test(TopReferrers::class, ['pageFilters' => $filters])->assertOk()->assertSee('linkedin.com');
            Livewire::test(TopProducts::class, ['pageFilters' => $filters])->assertOk()->assertSee('No product pages viewed');
            Livewire::test(VisitorDevices::class, ['pageFilters' => $filters])->assertOk()->assertSee('Computer');
        }

        Livewire::test(WebsiteVisits::class)->assertOk()->set('filters.period', 7)->assertOk();
    }

    public function test_customers_cannot_see_statistics(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/visits')->assertForbidden();
    }
}
