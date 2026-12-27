<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use App\Models\Post;
use App\Models\SlipwindOrder;
use App\Support\AnalyticsReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The first thing on the dashboard: how many people visited, and where the blog stands.
 */
class SiteOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $stats = [];

        if (auth()->user()?->isAdmin() === true) {
            $stats[] = Stat::make('New leads', number_format(Lead::query()->where('status', 'new')->where('kind', '!=', 'updates')->count()))
                ->description(number_format(Lead::query()->where('created_at', '>=', now()->subDays(30))->count()).' in the last 30 days')
                ->url('/admin/leads');
            $stats[] = Stat::make('Payments to check', number_format(SlipwindOrder::query()->where('status', 'waiting')->count()))
                ->description(number_format(SlipwindOrder::query()->where('status', 'approved')->count()).' approved so far')
                ->url('/admin/slipwind-orders');

            $today = AnalyticsReport::lastDays(1)->totals();
            $week = AnalyticsReport::lastDays(7)->totals();
            $month = AnalyticsReport::lastDays(30)->totals();

            $stats[] = Stat::make('Visitors today', number_format($today['visitors']))
                ->description(number_format($today['page_views']).' page views');
            $stats[] = Stat::make('Visitors, last 7 days', number_format($week['visitors']))
                ->description(number_format($week['page_views']).' page views');
            $stats[] = Stat::make('Visitors, last 30 days', number_format($month['visitors']))
                ->description(number_format($month['clicks']).' contact and button clicks')
                ->url('/admin/analytics');
        }

        $live = Post::query()->live()->count();
        $drafts = Post::query()->where('status', 'draft')->count();

        $stats[] = Stat::make('Blog posts', $live)
            ->description($drafts.' '.str('draft')->plural($drafts).' not yet live');

        return $stats;
    }
}
