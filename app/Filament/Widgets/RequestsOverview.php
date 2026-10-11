<?php

namespace App\Filament\Widgets;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\IsoRequests\IsoRequestResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\IsoRequest;
use App\Models\Order;
use App\Support\VisitStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

class RequestsOverview extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $visits = new VisitStats(7);
        $today = $visits->today();

        return [
            $this->inbox('Quotation requests', IsoRequest::class, IsoRequestResource::getUrl('index'))
                ->icon(Heroicon::OutlinedDocumentCheck),
            $this->inbox('Product requests', Order::class, OrderResource::getUrl('index'))
                ->icon(Heroicon::OutlinedShoppingCart),
            $this->inbox('Enquiries and messages', [Enquiry::class, ContactMessage::class], EnquiryResource::getUrl('index'))
                ->icon(Heroicon::OutlinedChatBubbleLeftRight),
            Stat::make('Visitors today', Number::format($today['visitors']))
                ->icon(Heroicon::OutlinedEye)
                ->description(Number::format($visits->totals()['visitors']).' in the last 7 days')
                ->chart(collect($visits->daily())->pluck('visitors')->all())
                ->chartColor('primary')
                ->url(route('filament.admin.pages.visits')),
        ];
    }

    /**
     * @param  class-string<Model>|array<int, class-string<Model>>  $models
     */
    private function inbox(string $label, string|array $models, string $url): Stat
    {
        $new = 0;
        $thisWeek = 0;

        foreach ((array) $models as $model) {
            $new += $model::query()->where('status', SubmissionStatus::New)->count();
            $thisWeek += $model::query()->where('created_at', '>=', now()->subDays(7))->count();
        }

        return Stat::make($label, Number::format($new).' new')
            ->description(Number::format($thisWeek).' received in the last 7 days')
            ->color($new > 0 ? 'info' : 'gray')
            ->url($url);
    }
}
