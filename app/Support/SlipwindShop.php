<?php

namespace App\Support;

use App\Models\SlipwindOrder;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Selling the full games by bank transfer. It began with Slipwind and now serves every game in App\Support\Games. The payment details, the alert address and the unlock codes are
 * files on the server only, because this repository is public.
 */
class SlipwindShop
{
    public const PRICE = 'Rs 200';

    public static function folder(string $sub = ''): string
    {
        return storage_path('app/private/slipwind'.($sub === '' ? '' : '/'.$sub));
    }

    private static function read(string $file): string
    {
        return is_file($file) ? trim((string) file_get_contents($file)) : '';
    }

    public static function payDetails(): string
    {
        return self::read(public_path('play/slipwind-pay.txt'));
    }

    public static function link(SlipwindOrder $order): string
    {
        return url(($order->game === 'slipwind' ? '/slipwind' : '/games').'/order/'.$order->token);
    }

    public static function normaliseTxn(string $id): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $id));
    }

    /** @return list<string> codes of one game not yet given to anybody */
    public static function freeCodes(string $game = 'slipwind'): array
    {
        $all = array_values(array_filter(array_map('trim', explode("\n", self::read($game === 'slipwind' ? self::folder('codes.txt') : storage_path('app/private/games/'.basename($game).'/codes.txt'))))));

        return array_values(array_diff($all, SlipwindOrder::query()->whereNotNull('code')->pluck('code')->all()));
    }

    /** Approves an order. Throws with plain words when it cannot. */
    public static function approve(SlipwindOrder $order, string $txnId): void
    {
        $txn = self::normaliseTxn($txnId);
        if (strlen($txn) < 4) {
            throw new RuntimeException('Type the transaction ID from your SadaPay app.');
        }

        $used = SlipwindOrder::query()->where('txn_id', $txn)->whereKeyNot($order->getKey())->first();
        if ($used) {
            throw new RuntimeException("Duplicate: that transaction ID already unlocked order #{$used->id} ({$used->email}).");
        }

        $code = $order->code ?: (self::freeCodes($order->game)[0] ?? null);
        if ($code === null) {
            throw new RuntimeException('There are no unlock codes left on the server. Nothing was approved.');
        }

        $order->update(['status' => 'approved', 'txn_id' => $txn, 'code' => $code, 'note' => null, 'decided_at' => now()]);
        self::sendUnlock($order);
    }

    /** The second half of the emailed link. It is never shown on a page, so it proves that the email was read. */
    public static function mailKey(SlipwindOrder $order): string
    {
        return substr(hash_hmac('sha256', 'order mail '.$order->token, (string) config('app.key')), 0, 32);
    }

    /** Tells the buyer that the payment is approved, and notes when that email left. Says whether it did. */
    public static function sendUnlock(SlipwindOrder $order): bool
    {
        $game = Games::get($order->game);
        $sent = self::mail($order->email, "Payment approved: your {$game['name']} full game is open", "Your payment is approved. Thank you.\n\n"
            ."Open this link on the device you want to play on. The full game opens by itself:\n"
            .rtrim(url('/'), '/').$game['play'].'?unlock='.$order->token.'&mail='.self::mailKey($order)."\n\n"
            ."Your purchase belongs to this email address. On any other phone or computer, choose \"I already paid\" in the game and type {$order->email}.\n\n"
            ."The link signs in to your game, so do not share it.\n");
        if ($sent) {
            $order->update(['mailed_at' => now()]);
        }

        return $sent;
    }

    public static function reject(SlipwindOrder $order, string $why): void
    {
        $order->update(['status' => 'rejected', 'note' => $why, 'decided_at' => now()]);

        self::mail($order->email, 'About your '.Games::get($order->game)['name'].' payment', "I could not confirm your payment.\n\n{$why}\n\n"
            ."If you did pay, reply to this email with your receipt and I will check again.\n");
    }

    public static function received(SlipwindOrder $order): void
    {
        self::mail($order->email, Games::get($order->game)['name'].': I have your screenshot', "I check each payment by hand, so allow some time.\n\n"
            ."You will get another email when it is done. You can also look here:\n".self::link($order)."\n\n"
            ."If you did not send this, ignore this email.\n");

        $alert = self::read(self::folder('alert.txt')) ?: (string) config('mail.from.address');
        self::mail($alert, Games::get($order->game)['name']." payment to check (order #{$order->id})", "From: {$order->email}\n\n"
            ."Check it here:\n".url('/admin/slipwind-orders')."\n");
    }

    /** A mail that fails must not lose an order: it is logged, and the order page still shows the state. */
    private static function mail(string $to, string $subject, string $text): bool
    {
        try {
            Mail::raw($text, fn ($m) => $m->to($to)->subject($subject));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
