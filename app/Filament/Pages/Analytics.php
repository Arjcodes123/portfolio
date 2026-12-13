<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\GeoDatabaseReminder;
use App\Support\AnalyticsReport;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Visitors, pages, sources, countries and clicks, from the site's own anonymous tracking.
 */
class Analytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?string $navigationLabel = 'Visitors';

    protected static ?string $title = 'Visitors';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.analytics';

    public int $days = 30;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [GeoDatabaseReminder::class];
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, [1, 7, 30, 90, 365], true) ? $days : 30;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $report = AnalyticsReport::lastDays($this->days);
        $totals = $report->totals();
        $daily = $report->daily();

        return [
            'totals' => $totals,
            'daily' => $daily,
            'maxVisitors' => max(1, (int) $daily->max('visitors')),
            'topPages' => $report->topPages(),
            'referrers' => $report->referrers(),
            'countries' => $report->countries(),
            'visitorSplit' => $report->newAndReturning(),
            'devices' => $report->devices(),
            'clicks' => $report->clicks(),
            'ranges' => [1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'],
            'hasData' => $totals['page_views'] > 0,
        ];
    }
}
