<?php

namespace App\Filament\Pages;

use App\Support\FunnelReport;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Where people drop off, for client work and for the game, and which sources bring leads. */
class Funnels extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.funnels';

    public int $days = 30;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, [7, 30, 90, 365], true) ? $days : 30;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $report = new FunnelReport($this->days);

        return [
            'funnels' => ['Client work' => $report->work(), 'Slipwind' => $report->game()] + $report->otherGames(),
            'money' => $report->money(),
            'sources' => $report->sources(),
            'gameActions' => $report->gameActions(),
            'ranges' => [7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'],
        ];
    }
}
