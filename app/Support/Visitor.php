<?php

namespace App\Support;

/** What we keep about the device behind a request. Shared by the visit counter and the forms. */
class Visitor
{
    public static function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet/i', $agent) => 'tablet',
            (bool) preg_match('/mobi|android|iphone/i', $agent) => 'mobile',
            default => 'desktop',
        };
    }

    /** A campaign tag or site name: short, plain characters only. */
    public static function tag(mixed $value): ?string
    {
        $value = is_string($value) ? trim((string) preg_replace('/[^A-Za-z0-9 _.\-]/', '', $value)) : '';

        return $value === '' ? null : strtolower(substr($value, 0, 80));
    }

    /** Where the owner's alerts go. The file is on the server only, because the repository is public. */
    public static function ownerEmail(): string
    {
        $file = SlipwindShop::folder('alert.txt');

        return (is_file($file) ? trim((string) file_get_contents($file)) : '') ?: (string) config('mail.from.address');
    }
}
