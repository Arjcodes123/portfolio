<?php

namespace App\Filament\Widgets;

use App\Support\GeoCountry;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;

/**
 * Shown on the dashboard and the Analytics page only while the visitor-country file is missing or getting old.
 * The site normally refreshes it by itself; the button is there in case that failed.
 */
class GeoDatabaseReminder extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.geo-database-reminder';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() === true && GeoCountry::isUpdateDue();
    }

    public function updateNow(): void
    {
        abort_unless(auth()->user()?->isAdmin() === true, 403);
        @set_time_limit(180);

        $month = GeoCountry::update();

        $month === null
            ? Notification::make()->title('Could not download the country file just now. Try again later.')->danger()->send()
            : Notification::make()->title('Country file updated ('.$month.').')->success()->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $left = GeoCountry::daysLeft();

        return [
            'missing' => $left === null,
            'daysLeft' => $left,
            'daysOverdue' => $left !== null && $left < 0 ? abs($left) : 0,
            'age' => GeoCountry::ageInDays(),
        ];
    }
}
