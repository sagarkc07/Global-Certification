<?php

namespace App\Support;

use App\Models\PageView;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Read-only figures for the "Website visits" report, for the last N days (today included, Nepal time).
 */
final class VisitStats
{
    public const PERIODS = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];

    private CarbonImmutable $from;

    private CarbonImmutable $until;

    public function __construct(public readonly int $days = 30)
    {
        $this->until = CarbonImmutable::today(config('site.timezone'));
        $this->from = $this->until->subDays(max(1, $days) - 1);
    }

    public static function forPeriod(mixed $days): self
    {
        $days = (int) $days;

        return new self(array_key_exists($days, self::PERIODS) ? $days : 30);
    }

    /**
     * @return array{views: int, visitors: int}
     */
    public function totals(): array
    {
        return $this->totalsBetween($this->from, $this->until);
    }

    /**
     * Same figures for the equally long period just before, for the trend arrows.
     *
     * @return array{views: int, visitors: int}
     */
    public function previousTotals(): array
    {
        return $this->totalsBetween($this->from->subDays($this->days), $this->from->subDay());
    }

    /**
     * @return array{views: int, visitors: int}
     */
    public function today(): array
    {
        return $this->totalsBetween($this->until, $this->until);
    }

    /**
     * One entry per day, including days without visits.
     *
     * @return array<string, array{views: int, visitors: int}>
     */
    public function daily(): array
    {
        $rows = $this->query()
            ->selectRaw('viewed_on, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('viewed_on')
            ->get()
            ->keyBy(fn (PageView $row): string => substr((string) $row->viewed_on, 0, 10));

        $days = [];

        for ($day = $this->from; $day->lte($this->until); $day = $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $days[$day->toDateString()] = [
                'views' => (int) $row?->getAttribute('views'),
                'visitors' => (int) $row?->getAttribute('visitors'),
            ];
        }

        return $days;
    }

    /**
     * @return array<int, array{label: string, value: int, url: string}>
     */
    public function topPages(int $limit = 8): array
    {
        return $this->query()
            ->selectRaw('path, count(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit($limit)
            ->get()
            ->map(fn (PageView $row): array => [
                'label' => $row->path === '/' ? 'Home page' : $row->path,
                'value' => (int) $row->getAttribute('views'),
                'url' => url($row->path),
            ])
            ->all();
    }

    /**
     * Product pages ranked by views, with product names instead of web addresses.
     *
     * @return array<int, array{label: string, value: int, url: string}>
     */
    public function topProducts(int $limit = 6): array
    {
        $rows = $this->query()
            ->where('path', 'like', '/products/%')
            ->where('path', 'not like', '/products/%/%')
            ->selectRaw('path, count(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit($limit)
            ->get();

        $names = Product::query()
            ->whereIn('slug', $rows->map(fn (PageView $row): string => Str::after($row->path, '/products/')))
            ->pluck('name', 'slug');

        return $rows
            ->map(fn (PageView $row): array => [
                'label' => (string) ($names[Str::after($row->path, '/products/')] ?? $row->path),
                'value' => (int) $row->getAttribute('views'),
                'url' => url($row->path),
            ])
            ->all();
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    public function referrers(int $limit = 8): array
    {
        return $this->query()
            ->whereNotNull('referrer_host')
            ->selectRaw('referrer_host, count(distinct visitor) as visitors')
            ->groupBy('referrer_host')
            ->orderByDesc('visitors')
            ->limit($limit)
            ->get()
            ->map(fn (PageView $row): array => [
                'label' => (string) $row->referrer_host,
                'value' => (int) $row->getAttribute('visitors'),
            ])
            ->all();
    }

    /**
     * @return array<string, int> device label => visitors
     */
    public function devices(): array
    {
        $counts = $this->query()
            ->selectRaw('device, count(distinct visitor) as visitors')
            ->groupBy('device')
            ->pluck('visitors', 'device');

        $devices = [];

        foreach (PageView::DEVICES as $key => $label) {
            $devices[$label] = (int) ($counts[$key] ?? 0);
        }

        return $devices;
    }

    /**
     * @return array{views: int, visitors: int}
     */
    private function totalsBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $row = PageView::query()
            ->whereBetween('viewed_on', [$from->toDateString(), $until->toDateString()])
            ->selectRaw('count(*) as views, count(distinct visitor) as visitors')
            ->first();

        return [
            'views' => (int) $row?->getAttribute('views'),
            'visitors' => (int) $row?->getAttribute('visitors'),
        ];
    }

    /**
     * @return Builder<PageView>
     */
    private function query(): Builder
    {
        return PageView::query()->whereBetween('viewed_on', [$this->from->toDateString(), $this->until->toDateString()]);
    }
}
