<?php

namespace App\Http\Controllers;

use App\Models\SlipwindRoom;
use App\Models\SlipwindRoomJoin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Introduces Slipwind players to each other. A host opens a room and gets a short code; a friend leaves a connection
 * offer under that code; the host's game picks it up and leaves an answer. From then on the two browsers talk
 * directly and this site is not involved: no race data passes through here. No sessions, no cookies, no names.
 */
class SlipwindRoomController extends Controller
{
    /** Consonants that are not mistaken for one another, so that no code spells a word. */
    private const LETTERS = 'BCDFGHJKMNPQRTVWXY';

    private const MAX_ROOMS = 400;

    private const MAX_JOINS_PER_ROOM = 40;

    /** A friend whose game has stopped asking for this long is no longer waiting. */
    private const WAITING_SECONDS = 25;

    private const KEEP_MINUTES = 5;

    /** An offer or answer: printable text only, a few kilobytes. */
    private const TEXT = ['required', 'string', 'min:20', 'max:12000', 'regex:/\A[\x20-\x7e]+\z/'];

    public function create(): JsonResponse
    {
        SlipwindRoom::clearOld();

        if (SlipwindRoom::query()->count() >= self::MAX_ROOMS) {
            return $this->no('busy', 503);
        }

        do {
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];
            }
        } while (SlipwindRoom::query()->where('code', $code)->exists());

        $key = Str::random(40);
        SlipwindRoom::create(['code' => $code, 'key_hash' => hash('sha256', $key), 'seen_at' => now(), 'created_at' => now()]);

        return $this->yes(['code' => $code, 'key' => $key]);
    }

    /** The host's game calls this every few seconds: it says whether there is room and collects who is waiting. */
    public function host(Request $request, string $code): JsonResponse
    {
        $room = $this->hostRoom($request, $code);
        if ($room instanceof JsonResponse) {
            return $room;
        }

        $check = Validator::make($request->json()->all(), [
            'state' => ['required', 'in:open,full,racing'],
            'places' => ['required', 'integer', 'between:0,3'],
            'answers' => ['array', 'max:3'],
            'answers.*.id' => ['required', 'integer'],
            'answers.*.answer' => self::TEXT,
        ]);
        if ($check->fails()) {
            return $this->no('bad', 422);
        }
        $data = $check->validated();

        foreach ($data['answers'] ?? [] as $a) {
            $room->joins()->whereKey($a['id'])->whereNull('answer')->update(['answer' => $a['answer'], 'offer' => null]);
        }
        $room->update(['state' => $data['state'], 'places' => $data['places'], 'seen_at' => now()]);

        // Used or given up: the network addresses in it are not kept.
        $room->joins()->where('seen_at', '<=', now()->subMinutes(self::KEEP_MINUTES))->delete();

        $waiting = $data['state'] !== 'open' ? collect() : $room->joins()->whereNotNull('offer')
            ->where('seen_at', '>', now()->subSeconds(self::WAITING_SECONDS))
            ->orderBy('id')->limit((int) $data['places'])->get(['id', 'offer']);

        return $this->yes(['waiting' => $waiting->map(fn (SlipwindRoomJoin $j) => ['id' => $j->id, 'offer' => $j->offer])->values()]);
    }

    public function join(Request $request, string $code): JsonResponse
    {
        SlipwindRoom::clearOld();

        $check = Validator::make($request->json()->all(), ['offer' => self::TEXT]);
        if ($check->fails()) {
            return $this->no('bad', 422);
        }

        return DB::transaction(function () use ($code, $check) {
            $room = SlipwindRoom::query()->live()->where('code', $code)->first();
            if (! $room) {
                return $this->no('gone', 404);
            }

            $waiting = $room->joins()->whereNotNull('offer')->where('seen_at', '>', now()->subSeconds(self::WAITING_SECONDS))->count();
            if ($room->state === 'racing') {
                return $this->no('racing', 409);
            }
            if ($room->state === 'full' || $waiting >= $room->places || $room->joins()->count() >= self::MAX_JOINS_PER_ROOM) {
                return $this->no('full', 409);
            }

            $key = Str::random(40);
            $room->joins()->create(['key_hash' => hash('sha256', $key), 'offer' => $check->validated()['offer'], 'seen_at' => now()]);

            return $this->yes(['key' => $key]);
        });
    }

    /** The friend's game asks whether the host has answered yet. */
    public function answer(Request $request, string $code): JsonResponse
    {
        $room = SlipwindRoom::query()->live()->where('code', $code)->first();
        $join = $room?->joins()->where('key_hash', $this->hash($request))->first();
        if (! $room || ! $join) {
            return $this->no('gone', 404);
        }

        $join->update(['seen_at' => now()]);

        return $this->yes(['answer' => $join->answer, 'state' => $room->state, 'away' => (int) $room->seen_at->diffInSeconds(now(), true)]);
    }

    public function close(Request $request, string $code): JsonResponse
    {
        $room = $this->hostRoom($request, $code);
        if ($room instanceof JsonResponse) {
            return $room;
        }
        $room->delete();

        return $this->yes([]);
    }

    private function hostRoom(Request $request, string $code): SlipwindRoom|JsonResponse
    {
        $room = SlipwindRoom::query()->live()->where('code', $code)->first();
        if (! $room) {
            return $this->no('gone', 404);
        }

        return hash_equals($room->key_hash, $this->hash($request)) ? $room : $this->no('key', 403);
    }

    private function hash(Request $request): string
    {
        $key = $request->json('key');

        return hash('sha256', is_string($key) ? $key : '');
    }

    /** @param array<string, mixed> $data */
    private function yes(array $data): JsonResponse
    {
        return response()->json(['ok' => true] + $data, 200, ['Cache-Control' => 'no-store']);
    }

    private function no(string $why, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $why], $status, ['Cache-Control' => 'no-store']);
    }
}
