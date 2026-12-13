<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\StartSessionIfPresent;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;

/*
 * The public website. Loaded without the "web" middleware group, so visitors get no session and no cookie
 * from Laravel (the page can be cached by the CDN, and the tracker stays cookie-free).
 */
Route::get('/', [SiteController::class, 'home']);
Route::get('{name}.html', [SiteController::class, 'page'])->where('name', '[a-z0-9-]+');
Route::get('blog', [SiteController::class, 'blog']);
Route::get('blog/{slug}', [SiteController::class, 'post'])->where('slug', '[a-z0-9-]+');
Route::get('sitemap.xml', [SiteController::class, 'sitemap']);

// Our own anonymous visitor tracking (public/js/track.js). A session is read only if the request already carries
// one, which only a logged-in admin does: the owner's own visits are left out and visitors never get a cookie.
Route::post('a/e', [AnalyticsController::class, 'store'])
    ->middleware([EncryptCookies::class, StartSessionIfPresent::class, 'throttle:120,1']);
