<?php

namespace Tests\Feature;

use App\Models\SlipwindRoom;
use App\Models\SlipwindRoomJoin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlipwindRoomTest extends TestCase
{
    use RefreshDatabase;

    private const OFFER = '{"sdp":"v=0 an offer","ice":[]}';

    private const ANSWER = '{"sdp":"v=0 an answer","ice":[]}';

    /** @return array{0: string, 1: string} code and host key */
    private function room(): array
    {
        $r = $this->postJson('/slipwind/room')->assertOk()->assertCookieMissing('laravel_session')->json();
        $this->assertMatchesRegularExpression('/^[BCDFGHJKMNPQRTVWXY]{5}$/', $r['code']);

        return [$r['code'], $r['key']];
    }

    /** @param array<string, mixed> $more */
    private function host(string $code, string $key, array $more = [])
    {
        return $this->postJson("/slipwind/room/$code/host", $more + ['key' => $key, 'state' => 'open', 'places' => 3]);
    }

    public function test_a_friend_is_introduced_to_the_host(): void
    {
        [$code, $key] = $this->room();
        $friend = $this->postJson("/slipwind/room/$code/join", ['offer' => self::OFFER])->assertOk()->json('key');
        $this->postJson("/slipwind/room/$code/answer", ['key' => $friend])->assertOk()->assertJson(['answer' => null]);

        $waiting = $this->host($code, $key)->assertOk()->json('waiting');
        $this->assertSame(self::OFFER, $waiting[0]['offer']);

        $this->host($code, $key, ['answers' => [['id' => $waiting[0]['id'], 'answer' => self::ANSWER]]])->assertOk()->assertJsonCount(0, 'waiting');
        $this->postJson("/slipwind/room/$code/answer", ['key' => $friend])->assertOk()->assertJson(['answer' => self::ANSWER]);
        $this->assertNull(SlipwindRoomJoin::sole()->offer, 'the offer is dropped once answered');

        $this->postJson("/slipwind/room/$code/close", ['key' => $key])->assertOk();
        $this->assertSame(0, SlipwindRoom::count() + SlipwindRoomJoin::count());
        $this->postJson("/slipwind/room/$code/answer", ['key' => $friend])->assertNotFound();
    }

    public function test_only_the_right_key_works(): void
    {
        [$code, $key] = $this->room();
        $friend = $this->postJson("/slipwind/room/$code/join", ['offer' => self::OFFER])->json('key');

        foreach (['wrong', '', $friend, ['a']] as $bad) {
            $this->postJson("/slipwind/room/$code/host", ['key' => $bad, 'state' => 'open', 'places' => 3])->assertForbidden();
            $this->postJson("/slipwind/room/$code/close", ['key' => $bad])->assertForbidden();
        }
        $this->postJson("/slipwind/room/$code/answer", ['key' => $key])->assertNotFound();

        // A host cannot answer somebody waiting in another room.
        [$other, $otherKey] = $this->room();
        $this->host($other, $otherKey, ['answers' => [['id' => SlipwindRoomJoin::sole()->id, 'answer' => self::ANSWER]]])->assertOk();
        $this->assertNull(SlipwindRoomJoin::sole()->answer);
    }

    public function test_full_racing_and_unknown_rooms_say_so(): void
    {
        [$code, $key] = $this->room();
        $join = fn () => $this->postJson("/slipwind/room/$code/join", ['offer' => self::OFFER]);

        $this->host($code, $key, ['places' => 1]);
        $join()->assertOk();
        $join()->assertStatus(409)->assertJson(['error' => 'full']);

        // Somebody who gave up waiting does not keep the place.
        $this->travel(40)->seconds();
        $this->host($code, $key, ['places' => 1])->assertJsonCount(0, 'waiting');
        $join()->assertOk();

        $this->host($code, $key, ['state' => 'racing', 'places' => 0]);
        $join()->assertStatus(409)->assertJson(['error' => 'racing']);
        $this->postJson('/slipwind/room/BBBBB/join', ['offer' => self::OFFER])->assertNotFound()->assertJson(['error' => 'gone']);
        $this->postJson('/slipwind/room/abc/join', ['offer' => self::OFFER])->assertNotFound();
    }

    public function test_odd_or_oversized_input_is_refused(): void
    {
        [$code, $key] = $this->room();
        foreach ([null, '', 'short', str_repeat('a', 12001), "v=0 line\nbreaks are not sent raw", ['x' => 'y'], 'v=0 not plain letters: é é é é'] as $bad) {
            $this->postJson("/slipwind/room/$code/join", ['offer' => $bad])->assertStatus(422);
        }
        $this->host($code, $key, ['places' => 9])->assertStatus(422);
        $this->host($code, $key, ['state' => 'party'])->assertStatus(422);
        $this->host($code, $key, ['answers' => array_fill(0, 4, ['id' => 1, 'answer' => self::ANSWER])])->assertStatus(422);
        $this->assertSame(0, SlipwindRoomJoin::count());
    }

    public function test_connection_details_are_not_kept(): void
    {
        [$code, $key] = $this->room();
        $this->postJson("/slipwind/room/$code/join", ['offer' => self::OFFER])->assertOk();
        $this->host($code, $key, ['answers' => [['id' => SlipwindRoomJoin::sole()->id, 'answer' => self::ANSWER]]])->assertOk();
        $this->assertSame(1, SlipwindRoomJoin::count());
        $this->travel(6)->minutes();
        $this->host($code, $key, ['state' => 'racing', 'places' => 0])->assertOk();
        $this->assertSame([1, 0], [SlipwindRoom::count(), SlipwindRoomJoin::count()]);
    }

    public function test_rooms_run_out(): void
    {
        [$code, $key] = $this->room();
        $this->postJson("/slipwind/room/$code/join", ['offer' => self::OFFER])->assertOk();
        $this->travel(31)->minutes();
        $this->host($code, $key)->assertNotFound();
        $this->room();
        $this->assertSame([1, 0], [SlipwindRoom::count(), SlipwindRoomJoin::count()], 'the old room and its offer are deleted');
    }

    public function test_making_rooms_is_limited_and_does_not_use_up_other_limits(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/slipwind/room')->assertOk();
        }
        $this->postJson('/slipwind/room')->assertStatus(429);
        $this->post('/slipwind/unlock', [])->assertStatus(422);
    }
}
