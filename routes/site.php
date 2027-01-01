<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\SlipwindController;
use App\Http\Controllers\SlipwindRoomController;
use App\Http\Middleware\StartSessionIfPresent;
use App\Support\SitePages;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;

/*
 * The public website. Loaded without the "web" middleware group, so visitors get no session and no cookie
 * from Laravel (the page can be cached by the CDN, and the tracker stays cookie-free).
 */
Route::get('/', [SiteController::class, 'home']);
Route::get('{name}.html', [SiteController::class, 'old'])->where('name', '[a-z0-9-]+');
Route::get('{name}', [SiteController::class, 'page'])->whereIn('name', array_diff(SitePages::PAGES, ['index']));
Route::get('blog', [SiteController::class, 'blog']);
Route::get('blog/{slug}', [SiteController::class, 'post'])->where('slug', '[a-z0-9-]+');
Route::get('sitemap.xml', [SiteController::class, 'sitemap']);

// Our own anonymous visitor tracking (public/js/track.js). A session is read only if the request already carries
// one, which only a logged-in admin does: the owner's own visits are left out and visitors never get a cookie.
Route::post('a/e', [AnalyticsController::class, 'store'])
    ->middleware([EncryptCookies::class, StartSessionIfPresent::class, 'throttle:120,1']);

// The forms on the public pages: enquiries, game news and problem reports.
Route::post('lead', [LeadController::class, 'store'])->middleware('throttle:6,10,lead');
Route::get('thanks', [LeadController::class, 'thanks']);

// Selling the Slipwind full game. No sessions, so no CSRF token: an order does nothing until the admin approves it.
Route::get('slipwind/unlock', [SlipwindController::class, 'form']);
Route::post('slipwind/unlock', [SlipwindController::class, 'store'])->middleware('throttle:5,60');
Route::get('slipwind/order/{token}', [SlipwindController::class, 'order'])->where('token', '[A-Za-z0-9]{40}');
Route::get('slipwind/status/{token}', [SlipwindController::class, 'status'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1');

// The other games are sold the same way. A buyer's progress is kept here too, so it follows them to another device.
Route::get('games/order/{token}', [SlipwindController::class, 'order'])->where('token', '[A-Za-z0-9]{40}');
Route::prefix('games/{game}')->where(['game' => '[a-z0-9-]+', 'token' => '[A-Za-z0-9]{40}'])->group(function () {
    Route::get('unlock', [SlipwindController::class, 'form']);
    Route::post('unlock', [SlipwindController::class, 'store'])->middleware('throttle:5,60');
    Route::get('offer', [GameController::class, 'offer'])->middleware('throttle:60,1,game-offer');
    Route::post('save/{token}', [GameController::class, 'save'])->middleware('throttle:60,1,game-save');
});

// Players of any game sign in with a code sent by email, and their career is kept here.
Route::prefix('player')->group(function () {
    Route::post('code', [PlayerController::class, 'code'])->middleware('throttle:20,60,player-code');
    Route::post('enter', [PlayerController::class, 'enter'])->middleware('throttle:40,60,player-enter');
    Route::post('link', [PlayerController::class, 'link'])->middleware('throttle:40,60,player-link');
    Route::post('load', [PlayerController::class, 'load'])->middleware('throttle:120,1,player-load');
    Route::post('save', [PlayerController::class, 'save'])->middleware('throttle:120,1,player-save');
    Route::post('leave', [PlayerController::class, 'leave'])->middleware('throttle:40,60,player-leave');
});

// Slipwind with friends: the players' games are introduced here, then connect to each other directly. The last part of each
// throttle gives these calls a counter of their own. The limits are roomy because a household, or a whole mobile
// network, can share one address.
Route::prefix('slipwind/room')->where(['code' => '[A-Z]{5}'])->group(function () {
    Route::post('/', [SlipwindRoomController::class, 'create'])->middleware('throttle:12,10,slipwind-create');
    Route::post('{code}/join', [SlipwindRoomController::class, 'join'])->middleware('throttle:30,1,slipwind-join');
    Route::post('{code}/host', [SlipwindRoomController::class, 'host'])->middleware('throttle:240,1,slipwind-poll');
    Route::post('{code}/answer', [SlipwindRoomController::class, 'answer'])->middleware('throttle:240,1,slipwind-poll');
    Route::post('{code}/close', [SlipwindRoomController::class, 'close'])->middleware('throttle:30,1,slipwind-close');
});
