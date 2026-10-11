<?php

namespace App\Http\Controllers\Site;

use App\Enums\EnquiryService;
use App\Http\Controllers\Controller;
use App\Models\Accreditation;
use App\Models\Client;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\IsoStandard;
use App\Models\Service;
use App\Models\TeamMember;
use App\Support\StandardGuide;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'slides' => HeroSlide::query()->visible()->get(),
            'services' => Service::query()->visible()->get(),
            ...$this->standards(),
            'experts' => TeamMember::query()->visible()->where('show_on_home', true)->get(),
            'clients' => Client::query()->visible()->where('show_on_home', true)->get(),
            'accreditations' => Accreditation::query()->visible()->get(),
            'gallery' => GalleryImage::query()->visible()->get(),
        ]);
    }

    public function iso(): View
    {
        return view('site.iso', [
            ...$this->standards(),
            'accreditations' => Accreditation::query()->visible()->get(),
        ]);
    }

    public function isoStandard(IsoStandard $standard): View
    {
        abort_unless($standard->is_active, 404);

        return view('site.iso-standard', [
            'standard' => $standard,
            'guide' => StandardGuide::for($standard),
            'otherStandards' => IsoStandard::query()->visible()->whereKeyNot($standard->getKey())->get(),
            'accreditations' => Accreditation::query()->visible()->get(),
        ]);
    }

    public function clients(): View
    {
        return view('site.clients', [
            'clients' => Client::query()->visible()->get(),
            'gallery' => GalleryImage::query()->visible()->get(),
        ]);
    }

    public function team(): View
    {
        return view('site.team', [
            'teamMembers' => TeamMember::query()->visible()->get(),
        ]);
    }

    public function contact(Request $request): View
    {
        $service = is_string($value = $request->query('service')) ? EnquiryService::tryFrom($value) : null;

        return view('site.contact', [
            'activeForm' => $request->query('form') === 'enquiry' || $service !== null ? 'enquiry' : 'message',
            'selectedService' => $service,
            'services' => collect(EnquiryService::cases())->mapWithKeys(fn (EnquiryService $s): array => [$s->value => $s->getLabel()])->all(),
        ]);
    }

    /**
     * Featured standards are shown in full and the rest only briefly. When none is featured, all are shown in full.
     *
     * @return array{standards: Collection<int, IsoStandard>, featuredStandards: Collection<int, IsoStandard>, otherStandards: Collection<int, IsoStandard>}
     */
    private function standards(): array
    {
        $standards = IsoStandard::query()->visible()->get();
        $featured = $standards->filter(fn (IsoStandard $standard): bool => $standard->is_featured)->values();

        return [
            'standards' => $standards,
            'featuredStandards' => $featured->isEmpty() ? $standards : $featured,
            'otherStandards' => $featured->isEmpty() ? new Collection : $standards->reject(fn (IsoStandard $standard): bool => $standard->is_featured)->values(),
        ];
    }
}
