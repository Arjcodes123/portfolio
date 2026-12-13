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
