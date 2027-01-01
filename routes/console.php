<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

Artisan::command('cache:prune-expired', function () {
    $path = config('cache.stores.file.path');
    $removed = 0;

    if (is_string($path) && File::isDirectory($path)) {
        foreach (File::allFiles($path) as $file) {
            // Laravel's file cache starts each file with the ten-digit time it expires.
            $expires = file_get_contents($file->getPathname(), false, null, 0, 10);

            if (is_string($expires) && strlen($expires) === 10 && ctype_digit($expires) && (int) $expires < time()) {
                $removed += (int) File::delete($file->getPathname());
            }
        }
    }

    $this->info("Removed {$removed} expired cache entries.");
})->purpose('Delete expired file cache entries');

// Run every day by a cron job on the server. The copies are outside the website's folders.
Artisan::command('backup:database {folder}', function (string $folder) {
    $from = config('database.connections.sqlite.database');
    if (! is_dir($folder) && ! mkdir($folder, 0700, true)) {
        $this->error('The folder cannot be made.');

        return 1;
    }
    $to = rtrim($folder, '/').'/'.date('Y-m-d').'.sqlite';
    $new = $to.'.new';
    @unlink($new);
    (new PDO('sqlite:'.$from))->exec('VACUUM INTO '.(new PDO('sqlite::memory:'))->quote($new));
    $check = (new PDO('sqlite:'.$new))->query('PRAGMA integrity_check')->fetchColumn();
    if ($check !== 'ok') {
        $this->error('The copy is damaged: '.$check);

        return 1;
    }
    chmod($new, 0600);
    rename($new, $to);

    // Thirty days, and the first of each month for a year.
    foreach (glob(rtrim($folder, '/').'/????-??-??.sqlite') ?: [] as $file) {
        $day = basename($file, '.sqlite');
        $age = (time() - (int) strtotime($day)) / 86400;
        if ($age > 366 || $age > 30 && ! str_ends_with($day, '-01')) {
            unlink($file);
        }
    }
    $this->info('Copied to '.$to.', '.filesize($to).' bytes');

    return 0;
})->purpose('Copy the database to a folder outside the site');
