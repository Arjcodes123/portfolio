<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\SlipwindOrder;
use App\Support\Games;
use App\Support\SlipwindShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** The pay page of each game, the buyer's order page, and the question Slipwind asks. No sessions or cookies. */
class SlipwindController extends Controller
{
    public function form(string $game = 'slipwind'): Response
    {
        return $this->page('slipwind.unlock', ['game' => Games::get($game), 'pay' => SlipwindShop::payDetails(), 'errors_' => [], 'email' => '']);
    }

    public function store(Request $request, string $game = 'slipwind'): Response|RedirectResponse
    {
        $info = Games::get($game);
        $check = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:190'],
            'screenshot' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'website' => ['prohibited'], // left empty by people, filled by form robots
        ], [
            'screenshot.required' => 'Add the screenshot of your payment.',
            'screenshot.mimes' => 'The screenshot must be a JPG, PNG or WebP picture.',
            'screenshot.max' => 'The picture must be smaller than 8 MB.',
        ]);

        $pay = SlipwindShop::payDetails();
        if ($check->fails() || $pay === '') {
            return $this->page('slipwind.unlock', ['game' => $info, 'pay' => $pay, 'errors_' => $check->errors()->all(), 'email' => (string) $request->input('email')], 422);
        }

        $file = $request->file('screenshot');
        $token = Str::random(40);
        $name = $token.'.'.$file->guessExtension();
        $hash = (string) sha1_file($file->getRealPath());
        $file->move(SlipwindShop::folder('shots'), $name);

        $order = SlipwindOrder::create(['game' => $game, 'token' => $token, 'email' => strtolower((string) $request->input('email')),
            'screenshot' => $name, 'screenshot_hash' => $hash, 'player_id' => Player::byKey($request->input('player'))?->getKey()]);
        SlipwindShop::received($order);

        return redirect(SlipwindShop::link($order), 303);
    }

    public function order(string $token): Response
    {
        $order = SlipwindOrder::query()->where('token', $token)->firstOrFail();

        return $this->page('slipwind.order', ['order' => $order, 'game' => Games::get($order->game)]);
    }

    public function status(string $token): JsonResponse
    {
        $order = SlipwindOrder::query()->where('token', $token)->first();

        return response()->json(
            ['status' => $order->status ?? 'unknown', 'paid' => $order?->status === 'approved', 'code' => $order && $order->status === 'approved' ? $order->code : null],
            200,
            ['Cache-Control' => 'no-store'],
        );
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data, int $status = 200): Response
    {
        return response(view($view, $data)->render(), $status, [
            'Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex',
        ]);
    }
}
