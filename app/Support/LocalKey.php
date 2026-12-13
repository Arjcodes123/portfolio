<?php

namespace App\Support;

use RuntimeException;

/**
 * The app's encryption key when APP_KEY is not set: made once on the server and kept in a private file
 * (storage/app/private/.app-key), so the key never has to be typed, emailed or committed anywhere.
 */
class LocalKey
{
    public static function get(string $storagePath): string
    {
        $file = rtrim($storagePath, '/').'/app/private/.app-key';

        if (is_file($file) && ($key = trim((string) file_get_contents($file))) !== '') {
            return $key;
        }

        @mkdir(dirname($file), 0700, true);
        $handle = @fopen($file, 'x');

        if ($handle === false) {
            // Another request made it a moment ago.
            usleep(200_000);
            $key = is_file($file) ? trim((string) file_get_contents($file)) : '';

            if ($key === '') {
                throw new RuntimeException('Could not create the app key file.');
            }

            return $key;
        }

        $key = 'base64:'.base64_encode(random_bytes(32));
        fwrite($handle, $key);
        fclose($handle);
        @chmod($file, 0600);

        return $key;
    }
}
