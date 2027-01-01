<?php

namespace App\Http\Controllers;

use App\Models\GameSave;
use App\Models\SlipwindOrder;
use App\Support\Games;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What the games themselves ask the site for: the price, whether an order is paid, and a buyer's progress. No sessions or cookies. */
class GameController extends Controller
{
    private const DEVICES = 8;

    private const LARGEST = 200_000;

    public function offer(Request $request, string $game): JsonResponse
    {
        $order = $this->order($game, (string) $request->query('order'));

        return response()->json([
            'price' => Games::get($game)['price'],
            'paid' => $order !== null,
            'code' => $order?->code,
            'saves' => $order ? GameSave::query()->where('order_id', $order->getKey())->latest('updated_at')->pluck('save')->all() : [],
        ], 200, ['Cache-Control' => 'no-store']);
    }

    /** Keeps what one device sent. Only for approved orders, so nobody without a purchase can store anything here. */
    public function save(Request $request, string $game, string $token): JsonResponse
    {
        Games::get($game);
        $order = $this->order($game, $token);
        $save = $request->input('save');
        $device = $request->input('device');

        if (! $order) {
            return response()->json(['ok' => false], 404);
        }
        if (! is_string($save) || strlen($save) > self::LARGEST || ! is_array(json_decode($save, true))
            || ! is_string($device) || ! preg_match('/\A[a-z0-9]{8,24}\z/', $device)) {
            return response()->json(['ok' => false], 422);
        }

        $mine = GameSave::query()->where('order_id', $order->getKey());
        if ($request->boolean('reset')) {       // the player cleared their progress and means it
            (clone $mine)->where('device', '!=', $device)->delete();
        }
        GameSave::query()->updateOrCreate(['order_id' => $order->getKey(), 'device' => $device], ['save' => $save])->touch();

        // Each device starts from all the others added up, so the one unused for longest holds nothing that is not elsewhere.
        $old = (clone $mine)->orderByDesc('updated_at')->orderByDesc('id')->pluck('id')->slice(self::DEVICES);
        GameSave::query()->whereKey($old)->delete();

        return response()->json(['ok' => true]);
    }

    private function order(string $game, string $token): ?SlipwindOrder
    {
        return preg_match('/\A[A-Za-z0-9]{40}\z/', $token)
            ? SlipwindOrder::query()->where('token', $token)->where('game', $game)->where('status', 'approved')->first()
            : null;
    }
}
