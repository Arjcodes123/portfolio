<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Turns an IP address into a two-letter country code using the free DB-IP "IP to Country Lite" file
 * (storage/app/private/geo/dbip-country-lite.mmdb, refreshed with `php artisan analytics:update-geo`).
 * The IP is only used for this lookup and is never stored. Without the file the country is simply unknown.
 */
class GeoCountry
{
    /** DB-IP publishes a new file every month. */
    public const FRESH_DAYS = 30;

    /** The admin reminder starts this many days before the file counts as stale. */
    public const REMIND_DAYS_BEFORE = 7;

    /** Set in tests to point at a temporary file. */
    public static ?string $pathOverride = null;

    private static ?Reader $reader = null;

    private static ?string $readerPath = null;

    public static function path(): string
    {
        return self::$pathOverride ?? storage_path('app/private/geo/dbip-country-lite.mmdb');
    }

    /**
     * Days since the database file was last updated, or null when there is no file.
     */
    public static function ageInDays(): ?int
    {
        clearstatcache(true, self::path());

        return is_file(self::path()) ? (int) floor((time() - filemtime(self::path())) / 86400) : null;
    }

    /**
     * Days until the file counts as stale (negative once it is overdue), or null when there is no file.
     */
    public static function daysLeft(): ?int
    {
        $age = self::ageInDays();

        return $age === null ? null : self::FRESH_DAYS - $age;
    }

    public static function isUpdateDue(): bool
    {
        $left = self::daysLeft();

        return $left === null || $left <= self::REMIND_DAYS_BEFORE;
    }

    /**
     * Downloads this month's free DB-IP country file (or last month's, early in a month) and swaps it in.
     * Returns the month it came from, or null if nothing usable could be downloaded.
     */
    public static function update(): ?string
    {
        foreach ([now(), now()->subMonth()] as $month) {
            $url = 'https://download.db-ip.com/free/dbip-country-lite-'.$month->format('Y-m').'.mmdb.gz';

            try {
                $response = Http::timeout(120)->get($url);
            } catch (Throwable) {
                continue;
            }

            if (! $response->successful()) {
                continue;
            }

            $data = gzdecode($response->body());
            if ($data === false || strlen($data) < 1_000_000) {
                return null;
            }

            @mkdir(dirname(self::path()), 0775, true);
            file_put_contents(self::path().'.new', $data);
            rename(self::path().'.new', self::path());
            self::$reader = null;

            return $month->format('Y-m');
        }

        return null;
    }

    /**
     * Keeps the country file fresh without a cron job: after a response has gone out, try an update when one
     * is due, at most once every 12 hours.
     */
    public static function updateInBackgroundIfDue(): void
    {
        if (! self::isUpdateDue() || ! Cache::add('geo-update-attempt', true, now()->addHours(12))) {
            return;
        }

        app()->terminating(function (): void {
            @set_time_limit(180);
            self::update();
        });
    }

    public static function lookup(?string $ip): ?string
    {
        if ($ip === null || $ip === '' || ! is_file(self::path())) {
            return null;
        }

        try {
            if (self::$reader === null || self::$readerPath !== self::path()) {
                self::$reader = new Reader(self::path());
                self::$readerPath = self::path();
            }
            $record = self::$reader->get($ip);
            $code = is_array($record) ? ($record['country']['iso_code'] ?? null) : null;

            return is_string($code) && strlen($code) === 2 ? strtoupper($code) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * "PK" => "Pakistan". Falls back to the code when the name is unknown.
     */
    public static function name(string $code): string
    {
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-'.$code, 'en');
            if ($name !== '' && $name !== $code) {
                return $name;
            }
        }

        return $code;
    }
}
