<?php

namespace App\Providers;

use App\Models\Accreditation;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\Feature;
use App\Models\FestivalGreeting;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\TeamMember;
use App\Policies\SubmissionPolicy;
use App\Policies\WebsiteContentPolicy;
use App\Support\AdminPush;
use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SiteSettings::class);
        $this->app->singleton(AdminPush::class, fn (): AdminPush => new AdminPush);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureViews();
        $this->configurePolicies();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Link uploads through the host the visitor actually used (e.g. a phone on the office Wi-Fi), not only APP_URL.
        config(['filesystems.disks.public.url' => asset('storage')]);

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Public forms: 5 submissions per minute and 30 per day per visitor.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('public-forms', fn (Request $request): array => [
            Limit::perMinute(5)->by('form-minute:'.$request->ip()),
            Limit::perDay(30)->by('form-day:'.$request->ip()),
        ]);
    }

    protected function configureViews(): void
    {
        View::share('site', $this->app->make(SiteSettings::class));

        // Nav and footer share the same two small queries, run once per request.
        View::composer(['components.site.nav', 'components.site.footer'], function (ViewInstance $view): void {
            $view->with('menuStandards', once(fn () => IsoStandard::query()->visible()->limit(8)->get(['id', 'code', 'slug', 'name', 'color'])));
            $view->with('menuCategories', once(fn () => ProductCategory::query()
                ->ordered()
                ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
                ->get()
                ->filter(fn (ProductCategory $category): bool => (int) $category->products_count > 0)
                ->values()));
        });

        // Staff can preview any greeting (even a switched-off or future one) with ?preview_greeting={id}.
        View::composer('components.site.festival-greeting', function (ViewInstance $view): void {
            $previewId = request()->integer('preview_greeting');
            $preview = $previewId > 0 && Gate::allows('update', FestivalGreeting::class)
                ? FestivalGreeting::query()->find($previewId)
                : null;

            $view->with('greeting', $preview ?? FestivalGreeting::query()->live()->first());
            $view->with('isPreview', $preview !== null);
        });
    }

    protected function configurePolicies(): void
    {
        $content = [
            HeroSlide::class, Service::class, Feature::class, Client::class, Accreditation::class, TeamMember::class,
            GalleryImage::class, Product::class, ProductCategory::class, FestivalGreeting::class,
        ];

        foreach ($content as $model) {
            Gate::policy($model, WebsiteContentPolicy::class);
        }

        foreach ([IsoRequest::class, Order::class, Enquiry::class, ContactMessage::class] as $model) {
            Gate::policy($model, SubmissionPolicy::class);
        }
    }
}
