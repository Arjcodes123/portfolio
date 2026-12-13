<?php

namespace App\Support;

use App\Models\AnalyticsEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Numbers for the admin Analytics page and dashboard, from our own anonymous events.
 * "Visitors" counts a person once per day (the visitor hash changes daily), so a returning reader counts each day.
 */
class AnalyticsReport
{
    private const MAX_VIEWS_PER_VISITOR_PER_DAY = 100;

    public function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function lastDays(int $days): self
    {
        $to = CarbonImmutable::now();

        return new self($to->subDays($days - 1)->startOfDay(), $to);
    }

    /**
     * @return Builder<AnalyticsEvent>
     */
    private function events(?string $name = null): Builder
    {
        return $this->allEvents($name)
            ->where('suspect', false)
            ->whereNotIn('visitor', $this->busyVisitors());
    }

    /**
     * Every recorded event in the range, including the ones filtered out as bots.
     *
     * @return Builder<AnalyticsEvent>
     */
    private function allEvents(?string $name = null): Builder
    {
        return AnalyticsEvent::query()
            ->whereBetween('occurred_at', [$this->from, $this->to])
            ->when($name, fn (Builder $q) => $q->where('name', $name));
    }

    /**
     * Daily visitor codes that viewed more pages in a day than a person can read: treated as bots.
     *
     * @return Builder<AnalyticsEvent>
     */
    private function busyVisitors(): Builder
    {
        return $this->allEvents('page_view')->select('visitor')->groupBy('visitor')->havingRaw('count(*) > ?', [self::MAX_VIEWS_PER_VISITOR_PER_DAY]);
    }

    /**
     * Page views that were left out of every number because they look automated.
     */
    public function filteredBotViews(): int
    {
        return $this->allEvents('page_view')->count() - $this->events('page_view')->count();
    }

    /**
     * Visitors in the period split into people seen before the period began and people who are new.
     *
     * @return array{new: int, returning: int}
     */
    public function newAndReturning(): array
    {
        $ids = $this->events('page_view')->whereNotNull('returning_id')->distinct()->pluck('returning_id');
        $seenBefore = AnalyticsEvent::query()->where('occurred_at', '<', $this->from)->where('suspect', false)
            ->whereIn('returning_id', $ids)->distinct()->count('returning_id');

        return ['new' => $ids->count() - $seenBefore, 'returning' => $seenBefore];
    }

    /**
     * Visitors by country.
     *
     * @return Collection<int, array{code: string, name: string, visitors: int}>
     */
    public function countries(int $limit = 15): Collection
    {
        return $this->events('page_view')->selectRaw("coalesce(country, '') as code, count(distinct visitor) as visitors")
            ->groupBy('code')->orderByDesc('visitors')->limit($limit)->get()
            ->map(fn ($row): array => [
                'code' => $row->code,
                'name' => $row->code === '' ? 'Unknown' : GeoCountry::name($row->code),
                'visitors' => (int) $row->visitors,
            ]);
    }

    /**
     * @return array<string, int>
     */
    public function totals(): array
    {
        return [
            'visitors' => (int) $this->events('page_view')->distinct()->count('visitor'),
            'page_views' => $this->events('page_view')->count(),
            'clicks' => $this->events('cta_click')->count(),
            'bot_views_filtered' => $this->filteredBotViews(),
        ];
    }

    /**
     * Visitors and page views for every day in the range, including days with nothing.
     *
     * @return Collection<string, array{visitors: int, views: int}>
     */
    public function daily(): Collection
    {
        $rows = $this->events('page_view')
            ->selectRaw('date(occurred_at) as day, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('day')->get()->keyBy('day');

        $days = (int) $this->from->startOfDay()->diffInDays($this->to->startOfDay());

        return collect(range(0, $days))->mapWithKeys(function (int $offset) use ($rows): array {
            $day = $this->from->addDays($offset)->toDateString();

            return [$day => ['visitors' => (int) ($rows[$day]->visitors ?? 0), 'views' => (int) ($rows[$day]->views ?? 0)]];
        });
    }

    /**
     * @return Collection<int, array{path: string, views: int, visitors: int}>
     */
    public function topPages(int $limit = 15): Collection
    {
        return $this->events('page_view')
            ->selectRaw('path, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('path')->orderByDesc('views')->limit($limit)->get()
            ->map(fn ($row): array => ['path' => $row->path, 'views' => (int) $row->views, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function referrers(int $limit = 10): Collection
    {
        return $this->events('page_view')->selectRaw("coalesce(referrer_host, 'Direct or unknown') as label, count(distinct visitor) as visitors")
            ->groupBy('label')->orderByDesc('visitors')->limit($limit)->get()
            ->map(fn ($row): array => ['label' => $row->label, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function devices(): Collection
    {
        return $this->events('page_view')->selectRaw('device as label, count(distinct visitor) as visitors')
            ->groupBy('label')->orderByDesc('visitors')->get()
            ->map(fn ($row): array => ['label' => ucfirst($row->label), 'visitors' => (int) $row->visitors]);
    }

    /**
     * Clicks on the buttons and links marked with data-track, by name, with how many visitors made them.
     *
     * @return Collection<int, array{label: string, clicks: int, visitors: int}>
     */
    public function clicks(int $limit = 60): Collection
    {
        return $this->events('cta_click')->whereNotNull('detail')->selectRaw('detail as label, count(*) as clicks, count(distinct visitor) as visitors')
            ->groupBy('label')->orderByDesc('clicks')->limit($limit)->get()
            ->map(fn ($row): array => ['label' => $row->label, 'clicks' => (int) $row->clicks, 'visitors' => (int) $row->visitors]);
    }
}
