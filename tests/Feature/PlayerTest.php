<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Players\Pages\ListPlayers;
use App\Filament\Resources\SlipwindOrders\Pages\ListSlipwindOrders;
use App\Models\Career;
use App\Models\Player;
use App\Models\SlipwindOrder;
use App\Models\User;
use App\Support\SlipwindShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> the text of every email sent so far to an address */
    private function mails(string $to): array
    {
        return collect(Mail::mailer('array')->getSymfonyTransport()->messages())->map(fn ($m) => $m->getOriginalMessage())
            ->filter(fn ($m) => $m->getTo()[0]->getAddress() === $to)->map(fn ($m) => $m->getTextBody())->values()->all();
    }

    private function signIn(string $email): string
    {
        $this->postJson('/player/code', ['email' => $email])->assertOk();
        $mails = $this->mails(strtolower($email));
        preg_match('/\b\d{6}\b/', end($mails), $m);

        return $this->postJson('/player/enter', ['email' => $email, 'code' => $m[0]])->assertOk()->json('key');
    }

    private function career(int $races, array $more = []): string
    {
        return json_encode($more + ['name' => 'ARJ', 'races' => $races, 'earned' => $races * 50, 'coins' => 10, 'bikes' => ['plover' => []]]);
    }

    private function save(string $key, string $save, int $base, array $more = [])
    {
        return $this->postJson('/player/save', $more + ['key' => $key, 'game' => 'slipwind', 'save' => $save, 'base' => $base]);
    }

    private function load(string $key, array $more = [])
    {
        return $this->postJson('/player/load', $more + ['key' => $key, 'game' => 'slipwind']);
    }

    private function order(string $email): SlipwindOrder
    {
        return SlipwindOrder::create(['game' => 'slipwind', 'token' => Str::random(40), 'email' => $email, 'screenshot' => 'x.png', 'screenshot_hash' => Str::random(40), 'status' => 'approved', 'code' => 'CODE-'.Str::random(5)]);
    }

    public function test_a_wiped_browser_gets_its_career_back(): void
    {
        $key = $this->signIn('Rider@Example.com');
        $this->load($key)->assertJson(['ok' => true, 'rev' => 0, 'save' => null, 'code' => null, 'email' => 'rider@example.com']);
        $this->save($key, $this->career(12), 0)->assertJson(['rev' => 1, 'save' => null]);

        $again = $this->signIn('rider@example.com');
        $this->assertNotSame($key, $again);
        $this->load($again)->assertJson(['rev' => 1, 'save' => $this->career(12)]);
        $this->assertSame(1, Player::query()->count());
    }

    public function test_less_never_replaces_more_and_nothing_is_thrown_away(): void
    {
        $key = $this->signIn('a@example.com');
        $this->save($key, $this->career(30), 0)->assertJson(['rev' => 1]);
        $this->save($key, $this->career(0), 0)->assertJson(['rev' => 1, 'save' => $this->career(30)]);      // an empty new browser
        $this->save($key, $this->career(3), 1)->assertJson(['rev' => 1, 'save' => $this->career(30)]);      // even from the newest version
        $this->save($key, $this->career(33), 0)->assertJson(['rev' => 2, 'save' => null]);                  // further on without having heard of version 1

        $this->save($key, $this->career(33, ['coins' => 1]), 1)->assertJson(['save' => $this->career(33)]);       // as far, but not from the newest
        $this->save($key, $this->career(33, ['coins' => 1]), 2)->assertJson(['rev' => 3, 'save' => null]);        // a purchase
        $this->save($key, $this->career(1), 3, ['reset' => true])->assertJson(['rev' => 4, 'save' => null]);      // starts over on purpose
        $this->save($key, $this->career(34), 3)->assertJson(['rev' => 4, 'save' => $this->career(1)]);      // another device with the old one does not undo that
        $kept = Career::query()->first()->versions()->pluck('save')->all();
        foreach ([3, 30, 33, 34] as $n) {
            $this->assertNotEmpty(array_filter($kept, fn ($s) => json_decode($s, true)['races'] === $n), "the career with {$n} races");
        }

        for ($i = 2; $i < 40; $i++) {
            $this->travel(1)->hours();
            $this->save($key, $this->career($i), $i + 2)->assertJson(['rev' => $i + 3]);
        }
        $this->assertSame(10, Career::query()->first()->versions()->count());
    }

    public function test_a_lost_answer_does_not_cost_the_next_save(): void
    {
        $key = $this->signIn('a@example.com');
        $this->save($key, $this->career(5), 0, ['at' => 1000]);
        $this->save($key, $this->career(5, ['coins' => 3]), 0, ['at' => 2000])->assertJson(['rev' => 2, 'save' => null]);
        $this->save($key, $this->career(5, ['coins' => 9]), 0, ['at' => 1500])->assertJson(['rev' => 2, 'save' => $this->career(5, ['coins' => 3])]);
        $other = $this->signIn('a@example.com');
        $this->save($other, $this->career(5, ['coins' => 9]), 0, ['at' => 9000])->assertJson(['rev' => 2, 'save' => $this->career(5, ['coins' => 3])]);
    }

    public function test_codes_cannot_be_guessed_reused_or_kept(): void
    {
        $this->postJson('/player/code', ['email' => 'not an address'])->assertStatus(422);
        $this->postJson('/player/code', ['email' => 'a@example.com'])->assertOk();
        preg_match('/\b\d{6}\b/', $this->mails('a@example.com')[0], $m);
        $wrong = $m[0] === '111111' ? '222222' : '111111';
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/player/enter', ['email' => 'a@example.com', 'code' => $wrong])->assertStatus(422);
        }
        $this->postJson('/player/enter', ['email' => 'a@example.com', 'code' => $m[0]])->assertStatus(422);

        $this->signIn('b@example.com');
        preg_match('/\b\d{6}\b/', $this->mails('b@example.com')[0], $m);
        $this->postJson('/player/enter', ['email' => 'b@example.com', 'code' => $m[0]])->assertStatus(422);

        $this->postJson('/player/code', ['email' => 'c@example.com'])->assertOk();
        preg_match('/\b\d{6}\b/', $this->mails('c@example.com')[0], $m);
        $this->travel(21)->minutes();
        $this->postJson('/player/enter', ['email' => 'c@example.com', 'code' => $m[0]])->assertStatus(422);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/player/code', ['email' => 'd@example.com'])->assertOk();
        }
        $this->postJson('/player/code', ['email' => 'd@example.com'])->assertStatus(429);
        $this->assertSame(0, DB::table('player_codes')->where('hash', 'like', '%'.$m[0].'%')->count());
    }

    public function test_players_cannot_reach_each_other(): void
    {
        $a = $this->signIn('a@example.com');
        $b = $this->signIn('b@example.com');
        $this->save($a, $this->career(9), 0);
        $this->load($b)->assertJson(['rev' => 0, 'save' => null]);
        $this->load(str_repeat('x', 48))->assertStatus(401);
        $this->save('', $this->career(9), 0)->assertStatus(401);
        $this->save($a, 'nonsense', 1)->assertStatus(422);
        $this->save($a, '{"a":"'.str_repeat('x', 200_001).'"}', 1)->assertStatus(422);
        $this->postJson('/player/load', ['key' => $a, 'game' => 'nothing'])->assertNotFound();
        $this->postJson('/player/leave', ['key' => $a])->assertOk();
        $this->load($a)->assertStatus(401);
    }

    public function test_whoever_paid_gets_the_full_game_with_their_address_or_the_link(): void
    {
        $order = $this->order('buyer@example.com');
        $order->update(['status' => 'waiting', 'code' => null]);
        $key = $this->signIn('buyer@example.com');
        $this->load($key)->assertJson(['code' => null]);

        @mkdir(SlipwindShop::folder(), 0755, true);
        $file = SlipwindShop::folder('codes.txt');
        $made = ! is_file($file) && file_put_contents($file, "SLIP-1\n");
        SlipwindShop::approve($order, 'TXN 5005');
        if ($made) {
            unlink($file);
        }
        $order->refresh();
        $this->assertNotNull($order->mailed_at);
        $this->load($key)->assertJson(['code' => $order->code]);

        // the emailed link signs in on a browser that has never been here; the address shown on the order page does not
        $mails = $this->mails('buyer@example.com');
        preg_match('~/play/slipwind/\?unlock=(\w{40})&mail=(\w{32})~', end($mails), $m);
        $this->assertSame($order->token, $m[1]);
        $this->get('/slipwind/order/'.$order->token)->assertOk()->assertDontSee($m[2]);
        $this->postJson('/player/link', ['order' => $m[1], 'mail' => 'wrong'])->assertStatus(422);
        $this->postJson('/player/link', ['order' => $m[1]])->assertStatus(422);
        $new = $this->postJson('/player/link', ['order' => $m[1], 'mail' => $m[2]])->assertOk()->assertJson(['email' => 'buyer@example.com'])->json('key');
        $this->load($new)->assertJson(['code' => $order->code]);
        $this->load($this->signIn('someone@example.com'))->assertJson(['code' => null]);
    }

    public function test_a_purchase_with_another_address_stays_with_the_player_who_opened_it(): void
    {
        $order = $this->order('wallet@example.com');
        $key = $this->signIn('me@example.com');
        $this->load($key, ['order' => $order->token])->assertJson(['code' => $order->code]);
        $this->load($key)->assertJson(['code' => $order->code]);
        $thief = $this->signIn('thief@example.com');
        $this->load($thief, ['order' => $order->token]);
        $this->load($thief)->assertJson(['code' => null]);
    }

    public function test_the_admin_can_send_the_email_again_and_put_an_older_career_back(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $key = $this->signIn('a@example.com');
        $this->save($key, $this->career(40), 0);
        $this->save($key, $this->career(0), 1, ['reset' => true]);
        $order = $this->order('a@example.com');
        $this->actingAs($admin);

        $this->get('/admin/players')->assertOk()->assertSee('a@example.com')->assertSee('0 races');
        $version = Career::query()->first()->versions()->first();
        Livewire::test(ListPlayers::class)->callTableAction('restore', Player::query()->first(), ['version' => $version->id])->assertHasNoTableActionErrors();
        $this->load($key)->assertJson(['rev' => 3, 'forced' => 3, 'save' => $this->career(40)]);
        $this->save($key, $this->career(41), 2)->assertJson(['save' => $this->career(40)]);      // a device that has not heard of it yet

        Livewire::test(ListSlipwindOrders::class)->assertSee('Email not sent')->callTableAction('again', $order);
        $this->assertNotNull($order->fresh()->mailed_at);
        $mails = $this->mails('a@example.com');
        $this->assertStringContainsString('&mail='.SlipwindShop::mailKey($order), end($mails));
    }

    public function test_the_daily_copy_opens_and_old_ones_go(): void
    {
        $from = tempnam(sys_get_temp_dir(), 'db');
        (new \PDO('sqlite:'.$from))->exec('create table t(a); insert into t values (7)');
        $to = sys_get_temp_dir().'/copies'.bin2hex(random_bytes(4));
        mkdir($to);
        foreach (['2026-01-02', '2026-11-01', now()->subDays(3)->format('Y-m-d')] as $day) {
            touch("$to/$day.sqlite");
        }
        config(['database.connections.sqlite.database' => $from]);
        $this->artisan('backup:database', ['folder' => $to])->assertSuccessful();
        $this->assertSame(7, (int) (new \PDO("sqlite:$to/".date('Y-m-d').'.sqlite'))->query('select a from t')->fetchColumn());
        $this->assertFileDoesNotExist("$to/2026-01-02.sqlite");
        $this->assertFileExists("$to/2026-11-01.sqlite");
    }
}
