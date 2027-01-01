<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Player;
use App\Models\SlipwindOrder;
use App\Support\Games;
use App\Support\SlipwindShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Players of the games: signing in with a code sent by email, and the career kept under that address.
 * The browser sends its key in the body of each call, so there are no cookies and no sessions.
 */
class PlayerController extends Controller
{
    private const LARGEST = 200_000;

    /** Emails a code. The answer is the same whether or not the address is known here. */
    public function code(Request $request): JsonResponse
    {
        $email = self::email($request);
        if ($email === null) {
            return $this->no('That does not look like an email address.');
        }
        if (RateLimiter::tooManyAttempts('player-code:'.$email, 5)) {
            return $this->no('Too many codes were asked for. Use the newest one, or try again in an hour.', 429);
        }
        RateLimiter::hit('player-code:'.$email, 3600);

        $code = (string) random_int(100000, 999999);
        DB::table('player_codes')->updateOrInsert(['email' => $email], ['hash' => self::hash($email, $code), 'tries' => 0, 'expires_at' => now()->addMinutes(20)]);
        try {
            Mail::raw("Your code is {$code}\n\nType it in the game. It works for 20 minutes.\n\nIf you did not ask for this, ignore this email. Nobody can get in without the code.\n",
                fn ($m) => $m->to($email)->subject("{$code} is your game code"));
        } catch (Throwable $e) {
            report($e);

            return $this->no('The email could not be sent. Try again in a minute.', 503);
        }

        return $this->yes([]);
    }

    public function enter(Request $request): JsonResponse
    {
        $email = self::email($request);
        $row = $email === null ? null : DB::table('player_codes')->where('email', $email)->first();
        if (! $row || now()->gt($row->expires_at) || $row->tries >= 6) {
            return $this->no('That code is too old. Ask for a new one.');
        }
        DB::table('player_codes')->where('id', $row->id)->increment('tries');
        if (! hash_equals($row->hash, self::hash($email, preg_replace('/\D/', '', (string) $request->input('code'))))) {
            return $this->no('That is not the code. Check the newest email.');
        }
        DB::table('player_codes')->where('id', $row->id)->delete();

        return $this->yes(['key' => $this->player($email)->signIn(), 'email' => $email]);
    }

    /** The link in the approval email. Its second part is only ever in that email, so whoever has it can read that mailbox. */
    public function link(Request $request): JsonResponse
    {
        $token = (string) $request->input('order');
        $order = SlipwindOrder::query()->where('token', $token)->where('status', 'approved')->first();
        if (! $order || ! hash_equals(SlipwindShop::mailKey($order), (string) $request->input('mail'))) {
            return $this->no('That link is not complete.');
        }

        return $this->yes(['key' => $this->player($order->email)->signIn(), 'email' => $order->email]);
    }

    public function load(Request $request): JsonResponse
    {
        $game = Games::get((string) $request->input('game'))['slug'];
        $player = Player::byKey($request->input('key'));
        if (! $player) {
            return $this->no('Sign in again.', 401);
        }
        $player->update(['seen_at' => now()]);

        // A paid link opened while signed in belongs to this player from now on, even if they paid with another address.
        if (is_string($request->input('order')) && strlen($request->input('order')) === 40) {
            SlipwindOrder::query()->where('token', $request->input('order'))->where('game', $game)->whereNull('player_id')->update(['player_id' => $player->getKey()]);
        }

        return $this->state($player, $game, $player->careers()->where('game', $game)->first());
    }

    public function save(Request $request): JsonResponse
    {
        $game = Games::get((string) $request->input('game'))['slug'];
        $player = Player::byKey($request->input('key'));
        if (! $player) {
            return $this->no('Sign in again.', 401);
        }
        $save = $request->input('save');
        if (! is_string($save) || strlen($save) > self::LARGEST || ! is_array(json_decode($save, true))) {
            return $this->no('That save cannot be read.');
        }

        return $this->state($player, $game, Career::keep($player, $game, $save, (int) $request->input('base'), $request->boolean('reset'), $player->device, max(0, (int) $request->input('at'))), $save);
    }

    public function leave(Request $request): JsonResponse
    {
        if (is_string($request->input('key'))) {
            DB::table('player_devices')->where('hash', hash('sha256', $request->input('key')))->delete();
        }

        return $this->yes([]);
    }

    /** What the game needs to know. The save is left out when the device has just sent that very one. */
    private function state(Player $player, string $game, ?Career $career, ?string $sent = null): JsonResponse
    {
        return $this->yes(['email' => $player->email, 'paid' => $player->owns($game), 'code' => $player->unlockCode($game), 'rev' => (int) ($career->rev ?? 0), 'forced' => (int) ($career->forced ?? 0),
            'progress' => (int) ($career->progress ?? 0), 'save' => $career && $career->save !== $sent ? $career->save : null]);
    }

    private function player(string $email): Player
    {
        return Player::query()->firstOrCreate(['email' => $email]);
    }

    private static function email(Request $request): ?string
    {
        $email = is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : '';

        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private static function hash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }

    private function yes(array $more): JsonResponse
    {
        return response()->json(['ok' => true] + $more, 200, ['Cache-Control' => 'no-store']);
    }

    private function no(string $why, int $status = 422): JsonResponse
    {
        return response()->json(['ok' => false, 'why' => $why], $status, ['Cache-Control' => 'no-store']);
    }
}
