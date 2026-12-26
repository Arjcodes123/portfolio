<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A room in which Slipwind players find each other. It only lives while they are being introduced. */
class SlipwindRoom extends Model
{
    public const IDLE_MINUTES = 30;

    public const MAX_HOURS = 4;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['seen_at' => 'datetime', 'created_at' => 'datetime'];

    /** @return HasMany<SlipwindRoomJoin, $this> */
    public function joins(): HasMany
    {
        return $this->hasMany(SlipwindRoomJoin::class);
    }

    /** @param Builder<SlipwindRoom> $query */
    public function scopeLive(Builder $query): void
    {
        $query->where('seen_at', '>', now()->subMinutes(self::IDLE_MINUTES))
            ->where('created_at', '>', now()->subHours(self::MAX_HOURS));
    }

    /** There is no scheduler on this host, so every call to the room service clears what has run out. */
    public static function clearOld(): void
    {
        static::query()->where('seen_at', '<=', now()->subMinutes(self::IDLE_MINUTES))
            ->orWhere('created_at', '<=', now()->subHours(self::MAX_HOURS))->delete();
    }
}
