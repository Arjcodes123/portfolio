<?php

namespace Tests\Feature;

use App\Filament\Pages\Funnels;
use App\Enums\UserRole;
use App\Models\GameSave;
use App\Models\SlipwindOrder;
use App\Models\User;
use App\Support\Games;
use App\Support\SlipwindShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    private array $made = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->place(public_path('play/slipwind-pay.txt'), "Test bank\n123");
        $this->place(storage_path('app/private/games/two-thumb-crab/codes.txt'), "CRAB-1\nCRAB-2\n");
        $this->place(storage_path('app/private/games/clatterby-yard/codes.txt'), "YARD-1\n");
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter($this->made, 'is_file'));
        parent::tearDown();
    }

    private function place(string $file, string $text): void
    {
        if (is_file($file)) {
            return;
        }
        @mkdir(dirname($file), 0755, true);
        file_put_contents($file, $text);
        $this->made[] = $file;
    }

    private function buy(string $game): SlipwindOrder
    {
        $at = Games::get($game)['unlock'];
        $this->post($at, ['email' => 'B@example.com', 'screenshot' => UploadedFile::fake()->image('pay.png')])->assertStatus(303);

        return SlipwindOrder::query()->latest('id')->first();
    }

    public function test_the_catalogue_lists_every_game_with_its_price_and_both_buttons(): void
    {
        $page = $this->get('/games.html')->assertOk()->assertDontSee('[[price', false);
        foreach (array_keys(Games::ALL) as $slug) {
            $g = Games::get($slug);
            $page->assertSee($g['name'])->assertSee('href="'.$g['play'].'"', false)->assertSee('href="'.$g['unlock'].'"', false)->assertSee($g['price']);
            $this->get($g['page'])->assertOk()->assertSee($g['price'])->assertDontSee('[[price', false);
            $this->get($g['unlock'])->assertOk()->assertSee($g['name'])->assertSee('Test bank');
        }
        $this->get('/games')->assertRedirect('/games.html');
        $this->get('/')->assertSee('games.html', false);
        $this->get('/games/nothing/unlock')->assertNotFound();
        $this->get('/games/nothing/offer')->assertNotFound();
    }

    public function test_a_paid_order_opens_its_own_game_and_no_other(): void
    {
        $order = $this->buy('two-thumb-crab');
        $this->assertSame('two-thumb-crab', $order->game);
        $this->get('/games/order/'.$order->token)->assertOk()->assertSee('two-thumb-crab_order', false)->assertSee('About Two-Thumb Crab');
        $this->get('/games/two-thumb-crab/offer?order='.$order->token)->assertJson(['price' => 'Rs 200', 'code' => null, 'saves' => []]);

        SlipwindShop::approve($order, 'TXN 1001');
        $this->get('/games/two-thumb-crab/offer?order='.$order->token)->assertJson(['code' => 'CRAB-1']);
        $this->get('/games/clatterby-yard/offer?order='.$order->token)->assertJson(['code' => null]);
        $this->get('/games/order/'.$order->token)->assertSee('/play/two-thumb-crab/index.html?unlock='.$order->token, false);

        $second = $this->buy('clatterby-yard');
        try {
            SlipwindShop::approve($second, 'txn-1001');
            $this->fail('One payment opened two games.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Duplicate', $e->getMessage());
        }
    }

    public function test_slipwind_orders_still_work_as_before(): void
    {
        $order = $this->buy('slipwind');
        $this->assertSame('slipwind', $order->game);
        $this->assertStringContainsString('/slipwind/order/', SlipwindShop::link($order));
        $this->get('/slipwind/order/'.$order->token)->assertOk()->assertSee('slipwind_order', false);
        $this->get('/slipwind/status/'.$order->token)->assertJson(['status' => 'waiting', 'code' => null]);
    }

    public function test_a_buyers_progress_is_kept_for_each_device_and_nobody_elses_is(): void
    {
        $order = $this->buy('two-thumb-crab');
        $at = '/games/two-thumb-crab/save/'.$order->token;
        $send = fn (string $device, string $save, array $more = []) => $this->postJson($at, ['device' => $device, 'save' => $save] + $more);

        $send('phone0001', '{"coins":5}')->assertNotFound();      // not approved yet
        SlipwindShop::approve($order, 'TXN 2002');
        $send('phone0001', '{"coins":5}')->assertOk();
        $send('laptop001', '{"coins":9}')->assertOk();
        $send('phone0001', '{"coins":7}')->assertOk();
        $this->assertEqualsCanonicalizing(['{"coins":7}', '{"coins":9}'], $this->get('/games/two-thumb-crab/offer?order='.$order->token)->json('saves'));

        $send('phone0001', 'not json')->assertStatus(422);
        $send('../etc', '{}')->assertStatus(422);
        $send('phone0001', '{"a":"'.str_repeat('x', 200_001).'"}')->assertStatus(422);
        $this->postJson('/games/clatterby-yard/save/'.$order->token, ['device' => 'phone0001', 'save' => '{}'])->assertNotFound();
        $this->postJson('/games/two-thumb-crab/save/'.str_repeat('a', 40), ['device' => 'phone0001', 'save' => '{}'])->assertNotFound();

        for ($i = 10; $i < 22; $i++) {
            $send('device00'.$i, '{"coins":1}')->assertOk();
        }
        $this->assertSame(8, GameSave::query()->count());

        $send('phone0001', '{"coins":0}', ['reset' => true])->assertOk();      // the player cleared everything
        $this->assertSame(['{"coins":0}'], $this->get('/games/two-thumb-crab/offer?order='.$order->token)->json('saves'));
    }

    public function test_the_admin_pages_show_every_game(): void
    {
        SlipwindShop::approve($this->buy('clatterby-yard'), 'TXN 3003');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $this->actingAs($admin);
        $this->get('/admin/slipwind-orders')->assertOk()->assertSee('Clatterby Yard');
        $this->get(Funnels::getUrl())->assertOk()->assertSee('Two-Thumb Crab')->assertSee('Game sales: Rs 200');
    }
}
