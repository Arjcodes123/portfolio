<?php

namespace App\Support;

use App\Models\AnalyticsEvent;
use App\Models\Lead;
use App\Models\SlipwindOrder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The two ways this site earns: client work and the game. Visit steps count a person once per day (see
 * AnalyticsReport); leads and orders are exact.
 */
class FunnelReport
{
    private const WORK_PAGES = ['/work.html', '/about.html', '/case-%', '/blog%'];

    private const CONTACT_CLICKS = ['WhatsApp', 'Email', 'Phone', 'LinkedIn', 'Enquiry form sent'];

    private CarbonImmutable $from;

    public function __construct(public readonly int $days)
    {
        $this->from = CarbonImmutable::now()->subDays($days - 1)->startOfDay();
    }

    /** @return Builder<AnalyticsEvent> */
    private function events(string $name): Builder
    {
        return AnalyticsEvent::query()->where('name', $name)->where('suspect', false)->where('occurred_at', '>=', $this->from);
    }

    /** @param Builder<AnalyticsEvent> $query */
    private function people(Builder $query): int
    {
        return (int) $query->distinct()->count('visitor');
    }

    /** @return Builder<Lead> */
    private function enquiries(): Builder
    {
        return Lead::query()->where('kind', 'enquiry')->where('created_at', '>=', $this->from);
    }

    /** @return list<array{step: string, count: int}> */
    public function work(): array
    {
        return [
            ['step' => 'Visited the site (game pages left out)', 'count' => $this->people($this->events('page_view')->where('path', 'not like', '%slipwind%')->where('path', 'not like', '/play/%')->where('path', 'not like', '/games%')->whereNotIn('path', array_column(Games::ALL, 'page')))],
            ['step' => 'Read work, about, a case study or the blog', 'count' => $this->people($this->events('page_view')->where(function (Builder $q) {
                foreach (self::WORK_PAGES as $path) {
                    $q->orWhere('path', 'like', $path);
                }
            }))],
            ['step' => 'Opened the contact page', 'count' => $this->people($this->events('page_view')->where('path', '/contact.html'))],
            ['step' => 'Clicked a contact link or sent the form', 'count' => $this->people($this->events('cta_click')->whereIn('detail', self::CONTACT_CLICKS))],
            ['step' => 'Became a lead (forms and ones you add)', 'count' => $this->enquiries()->count()],
            ['step' => 'Got a proposal', 'count' => $this->enquiries()->whereIn('status', ['proposal', 'won'])->count()],
            ['step' => 'Won', 'count' => $this->enquiries()->where('status', 'won')->count()],
        ];
    }

    /** @return list<array{step: string, count: int}> */
    public function game(): array
    {
        $orders = SlipwindOrder::query()->where('game', 'slipwind')->where('created_at', '>=', $this->from);

        return [
            ['step' => 'Saw the game page', 'count' => $this->people($this->events('page_view')->where('path', '/slipwind.html'))],
            ['step' => 'Opened the game', 'count' => $this->people($this->events('page_view')->where('path', 'like', '/play/slipwind%'))],
            ['step' => 'Started a race', 'count' => $this->people($this->events('game')->where('detail', 'like', 'race:%'))],
            ['step' => 'Opened the pay page', 'count' => $this->people($this->events('page_view')->where('path', '/slipwind/unlock'))],
            ['step' => 'Sent a payment screenshot', 'count' => (clone $orders)->count()],
            ['step' => 'Payment approved', 'count' => (clone $orders)->where('status', 'approved')->count()],
        ];
    }

    /** @return array<string, list<array{step: string, count: int}>> the newer games, by name */
    public function otherGames(): array
    {
        $all = [];
        foreach (Games::ALL as $slug => $game) {
            if ($slug === 'slipwind') {
                continue;
            }
            $orders = SlipwindOrder::query()->where('game', $slug)->where('created_at', '>=', $this->from);
            $all[$game['name']] = [
                ['step' => 'Saw the game page', 'count' => $this->people($this->events('page_view')->where('path', $game['page']))],
                ['step' => 'Opened the game', 'count' => $this->people($this->events('page_view')->where('path', 'like', '/play/'.$slug.'%'))],
                ['step' => 'Started playing', 'count' => $this->people($this->events('game')->where('detail', 'like', $slug.':%')->where('detail', '!=', $slug.':full game'))],
                ['step' => 'Opened the pay page', 'count' => $this->people($this->events('page_view')->where('path', $game['unlock']))],
                ['step' => 'Sent a payment screenshot', 'count' => (clone $orders)->count()],
                ['step' => 'Payment approved', 'count' => (clone $orders)->where('status', 'approved')->count()],
            ];
        }

        return $all;
    }

    /** @return array{won: int, game: int} rupees */
    public function money(): array
    {
        return [
            'won' => (int) $this->enquiries()->where('status', 'won')->sum('value'),
            'game' => (int) SlipwindOrder::query()->where('status', 'approved')->where('decided_at', '>=', $this->from)->pluck('game')->sum(fn (string $g): int => Games::rupees($g)),
        ];
    }

    /** @return Collection<int, array{source: string, visitors: int, contacted: int, leads: int, won: int}> */
    public function sources(): Collection
    {
        $key = fn (?string $s): string => filled($s) ? (string) $s : 'direct';
        $count = fn (Builder $q): Collection => $q->selectRaw('source, count(distinct visitor) as n')->groupBy('source')->get()
            ->mapWithKeys(fn ($r): array => [$key($r->source) => (int) $r->n]);

        $visitors = $count($this->events('page_view'));
        $contacted = $count($this->events('cta_click')->whereIn('detail', self::CONTACT_CLICKS));
        $leads = $this->enquiries()->get(['source', 'status'])->groupBy(fn (Lead $l): string => $key($l->source ? strtolower($l->source) : null));

        return $visitors->keys()->merge($leads->keys())->unique()->map(fn (string $s): array => [
            'source' => $s,
            'visitors' => $visitors[$s] ?? 0,
            'contacted' => $contacted[$s] ?? 0,
            'leads' => isset($leads[$s]) ? $leads[$s]->count() : 0,
            'won' => isset($leads[$s]) ? $leads[$s]->where('status', 'won')->count() : 0,
        ])->sortByDesc(fn (array $r): int => $r['leads'] * 100000 + $r['visitors'])->values()->take(20);
    }

    /** @return Collection<int, array{what: string, times: int, people: int}> */
    public function gameActions(): Collection
    {
        return $this->events('game')->whereNotNull('detail')->selectRaw('detail, count(*) as times, count(distinct visitor) as people')
            ->groupBy('detail')->orderByDesc('times')->limit(30)->get()
            ->map(fn ($r): array => ['what' => $r->detail, 'times' => (int) $r->times, 'people' => (int) $r->people]);
    }
}
