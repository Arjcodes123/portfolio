<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Brings the database up to date on the server without SSH: the first request after a deploy that adds
 * a migration runs it, then makes sure the admin account exists. A marker file holds the migrations it last
 * ran, so every other request only reads one small file.
 */
class Installer
{
    public const ADMIN_USERNAME = 'ARJcookie';

    public const ADMIN_EMAIL = 'arj@arjcodes.com';

    public static function runIfNeeded(): void
    {
        $marker = storage_path('app/private/.installed');
        $version = self::version();

        if (is_file($marker) && trim((string) file_get_contents($marker)) === $version) {
            return;
        }

        @mkdir(dirname($marker), 0700, true);
        $lock = fopen(storage_path('app/private/.install.lock'), 'c');

        if ($lock === false || ! flock($lock, LOCK_EX)) {
            return;
        }

        try {
            clearstatcache(true, $marker);
            if (is_file($marker) && trim((string) file_get_contents($marker)) === $version) {
                return;
            }

            self::run();
            file_put_contents($marker, $version);
        } catch (Throwable $e) {
            Log::error('Setup failed: '.$e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function run(): void
    {
        $database = config('database.connections.sqlite.database');

        if (config('database.default') === 'sqlite' && is_string($database) && $database !== ':memory:' && ! is_file($database)) {
            @mkdir(dirname($database), 0755, true);
            touch($database);
        }

        Artisan::call('migrate', ['--force' => true]);
        self::ensureAdmin();
    }

    /**
     * Creates the admin account once, with a long random password that nobody sees.
     * The owner sets a real one with "Forgot password" on the login page.
     */
    public static function ensureAdmin(): void
    {
        if (User::query()->where('email', self::ADMIN_EMAIL)->orWhere('username', self::ADMIN_USERNAME)->exists()) {
            return;
        }

        $user = new User([
            'name' => 'ARJ',
            'username' => self::ADMIN_USERNAME,
            'email' => self::ADMIN_EMAIL,
            'password' => Str::password(48),
        ]);
        $user->forceFill(['role' => UserRole::Admin, 'email_verified_at' => now()])->save();
    }

    private static function version(): string
    {
        $files = glob(database_path('migrations/*.php')) ?: [];

        return md5(implode('|', array_map('basename', $files)));
    }
}
