<?php

namespace App\Support;

/**
 * Every game on the site, in one place. A price changed here changes on the pages, on the pay page and inside the
 * two newer games (Slipwind carries its own copy of its price in the game itself).
 */
class Games
{
    public const ALL = [
        'slipwind' => [
            'name' => 'Slipwind',
            'price' => SlipwindShop::PRICE,
            'full' => 'Every circuit, road and bike.',
            'page' => '/slipwind',
            'unlock' => '/slipwind/unlock',
        ],
        'two-thumb-crab' => [
            'name' => 'Two-Thumb Crab',
            'price' => 'Rs 200',
            'full' => 'All ten beaches and every ghost race.',
            'page' => '/two-thumb-crab',
            'unlock' => '/games/two-thumb-crab/unlock',
        ],
    ];

    /** @return array{slug: string, name: string, price: string, full: string, page: string, unlock: string, play: string} */
    public static function get(string $slug): array
    {
        abort_unless(isset(self::ALL[$slug]), 404);

        return self::ALL[$slug] + ['slug' => $slug, 'play' => '/play/'.$slug.'/'];
    }

    public static function rupees(string $slug): int
    {
        return (int) preg_replace('/\D/', '', self::ALL[$slug]['price'] ?? '0');
    }
}
