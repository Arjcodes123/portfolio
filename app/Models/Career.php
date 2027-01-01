<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A player's progress in one game, with its last ten versions. */
class Career extends Model
{
    private const VERSIONS = 10;

    protected $guarded = [];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CareerVersion::class);
    }

    /** How far a save has come, as one number that only ever grows while somebody plays. */
    public static function measure(string $game, array $save): int
    {
        $n = fn (string $k): int => is_numeric($save[$k] ?? null) ? (int) max(0, min((float) $save[$k], 1e8)) : 0;

        return $game === 'slipwind'
            ? $n('races') * 1_000_000_000 + $n('earned')
            : $n('progress');
    }

    /**
     * Keeps what a device sent, unless that would put less in place of more. A device must have started from the newest
     * version ($base), or have come further than it. Whatever loses is kept as a version, so nothing is ever gone.
     */
    public static function keep(Player $player, string $game, string $save, int $base, bool $reset, int $writer = 0, int $sent = 0): self
    {
        return DB::transaction(function () use ($player, $game, $save, $base, $reset, $writer, $sent): self {
            $progress = self::measure($game, (array) json_decode($save, true));
            $career = self::query()->where('player_id', $player->getKey())->where('game', $game)->lockForUpdate()->first();
            if (! $career) {
                return self::create(['player_id' => $player->getKey(), 'game' => $game, 'save' => $save, 'progress' => $progress, 'rev' => 1, 'forced' => 0, 'writer' => $writer, 'sent' => $sent]);
            }
            if ($career->save === $save) {
                return $career;
            }

            // The device that wrote last may have missed the answer. Its next save still follows on from that one.
            $newest = $base === (int) $career->rev || $writer > 0 && $writer === (int) $career->writer && $sent > (int) $career->sent;
            $ok = $base >= $career->forced && ($newest && ($reset || $progress >= $career->progress) || $progress > $career->progress);
            if (! $ok) {
                $career->put($save, $progress, 'not used');

                return $career;
            }
            $last = $career->versions()->where('why', 'earlier')->latest('id')->first();
            if ($reset || ! $newest || ! $last || $last->created_at->lt(now()->subMinutes(30))) {
                $career->put($career->save, (int) $career->progress, $reset ? 'started over' : 'earlier');
            }
            $career->update(['save' => $save, 'progress' => $progress, 'rev' => $career->rev + 1, 'forced' => $reset ? $career->rev + 1 : $career->forced, 'writer' => $writer, 'sent' => $sent]);

            return $career;
        });
    }

    public function restore(CareerVersion $version): void
    {
        DB::transaction(function () use ($version): void {
            $this->put($this->save, (int) $this->progress, 'before restore');
            $this->update(['save' => $version->save, 'progress' => $version->progress, 'rev' => $this->rev + 1, 'forced' => $this->rev + 1, 'writer' => 0, 'sent' => 0]);
        });
    }

    /** The one that came furthest stays whatever its age; of the others the ten newest. */
    private function put(string $save, int $progress, string $why): void
    {
        if ($progress === 0 || $this->versions()->where('save', $save)->exists()) {
            return;
        }
        $this->versions()->create(['save' => $save, 'progress' => $progress, 'why' => $why]);
        $best = $this->versions()->orderByDesc('progress')->orderByDesc('id')->value('id');
        $old = $this->versions()->whereKeyNot($best)->orderByDesc('id')->pluck('id')->slice(self::VERSIONS - 1);
        $this->versions()->whereKey($old)->delete();
    }

    /** A line about a save for the admin. */
    public static function describe(string $game, string $save): string
    {
        $s = (array) json_decode($save, true);

        return $game === 'slipwind'
            ? sprintf('%s: circuit %d, %d races, %d wins, %d coins, %d bikes', $s['name'] ?? '?', $s['level'] ?? 1, $s['races'] ?? 0, $s['wins'] ?? 0, $s['coins'] ?? 0, count((array) ($s['bikes'] ?? [])))
            : sprintf('level %d, %d coins', $s['level'] ?? 1, $s['coins'] ?? 0);
    }
}
