<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Somebody who keeps their progress in the games under their email address. */
class Player extends Model
{
    protected $guarded = [];

    /** The signed-in browser this request came from. */
    public int $device = 0;

    protected $casts = ['seen_at' => 'datetime'];

    public function careers(): HasMany
    {
        return $this->hasMany(Career::class);
    }

    /** Signs one more browser in and returns the key it keeps. Only a hash of the key is stored here. */
    public function signIn(): string
    {
        $key = Str::random(48);
        DB::table('player_devices')->insert(['player_id' => $this->getKey(), 'hash' => hash('sha256', $key), 'created_at' => now(), 'updated_at' => now()]);
        $old = DB::table('player_devices')->where('player_id', $this->getKey())->orderByDesc('updated_at')->orderByDesc('id')->pluck('id')->slice(20);
        DB::table('player_devices')->whereIn('id', $old)->delete();

        return $key;
    }

    public static function byKey(mixed $key): ?self
    {
        if (! is_string($key) || ! preg_match('/\A[A-Za-z0-9]{48}\z/', $key)) {
            return null;
        }
        $device = DB::table('player_devices')->where('hash', hash('sha256', $key))->first();
        if (! $device) {
            return null;
        }
        DB::table('player_devices')->where('id', $device->id)->update(['updated_at' => now()]);

        $player = self::query()->find($device->player_id);
        if ($player) {
            $player->device = (int) $device->id;
        }

        return $player;
    }

    /** The unlock code of a game this player has paid for, whether it was bought with this address or opened while signed in. */
    public function unlockCode(string $game): ?string
    {
        return SlipwindOrder::query()->where('game', $game)->where('status', 'approved')
            ->where(fn ($q) => $q->where('player_id', $this->getKey())->orWhere('email', $this->email))->orderBy('id')->value('code');
    }
}
