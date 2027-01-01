<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The hand-built portfolio pages, kept as plain HTML files in resources/site so their markup stays exactly as
 * designed. Each one is served at a clean address (/work); the old /work.html redirects there for good. On the way out, two things are added:
 * the anonymous visit tracker, and a Blog link in the menu once there is a live post.
 */
class SitePages
{
    /** Page name => last change, for the sitemap. Order is the sitemap order. */
    public const PAGES = [
        'index', 'work', 'case-learning-platforms', 'case-painless-programming', 'case-locovise',
        'case-kitchen-artisan', 'case-woodmark-kitchen', 'about', 'contact', 'games', 'slipwind', 'two-thumb-crab', 'privacy', 'terms',
    ];

    private static ?bool $hasBlog = null;

    /** The address of a page on the site. */
    public static function address(string $name): string
    {
        return $name === 'index' ? '/' : '/'.$name;
    }

    public static function exists(string $name): bool
    {
        return in_array($name, self::PAGES, true) || $name === '404';
    }

    public static function path(string $name): string
    {
        return resource_path('site/'.$name.'.html');
    }

    public static function render(string $name): string
    {
        // [[price:slipwind]] in a page becomes that game's price, so a price is written in one place only.
        return self::decorate((string) preg_replace_callback('/\[\[price:([a-z0-9-]+)\]\]/',
            fn (array $m): string => e(Games::get($m[1])['price']), (string) file_get_contents(self::path($name))));
    }

    /**
     * Adds the tracker and, when the blog has posts, the Blog menu link. Used for the blog's own pages too.
     */
    public static function decorate(string $html): string
    {
        if (self::hasBlog() && ! str_contains($html, 'href="/blog"')) {
            $html = preg_replace(
                '/(<nav class="nav" id="nav"[^>]*>.*?)(\s*<a class="nav-cta")/s',
                '$1'."\n      <a href=\"/blog\">Blog</a>".'$2',
                $html,
                1,
            ) ?? $html;
        }

        return str_replace('</body>', '<script src="/js/track.js?v=2" defer></script>'."\n</body>", $html);
    }

    public static function hasBlog(): bool
    {
        if (self::$hasBlog !== null) {
            return self::$hasBlog;
        }

        try {
            return self::$hasBlog = Schema::hasTable('posts') && Post::query()->live()->exists();
        } catch (Throwable) {
            return self::$hasBlog = false;
        }
    }

    public static function forget(): void
    {
        self::$hasBlog = null;
    }
}
