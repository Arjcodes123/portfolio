<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

/**
 * Sends mail through the site's own mailbox with the Hostinger Mail API, so it is signed for this domain and
 * reaches the inbox. Mail sent with PHP's mail() was going to spam. The mailbox ID and the key are two lines in a
 * private file on the server, never in git. If the service does not answer, the message still goes out the old way.
 */
class HostingerMailTransport extends AbstractTransport
{
    public function __construct(private readonly string $mailbox, private readonly string $key, private readonly PhpMailTransport $spare)
    {
        parent::__construct();
    }

    public static function make(PhpMailTransport $spare): AbstractTransport
    {
        $file = storage_path('app/private/mail-api.txt');
        $lines = is_file($file) ? array_map('trim', file($file)) : [];

        return count($lines) >= 2 && $lines[0] !== '' && $lines[1] !== '' ? new self($lines[0], $lines[1], $spare) : $spare;
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        try {
            $reply = Http::withToken($this->key)->timeout(12)->post("https://api.mail.hostinger.com/api/v1/mailboxes/{$this->mailbox}/send", array_filter([
                'to' => array_map(fn (Address $a): string => $a->getAddress(), $email->getTo()),
                'displayName' => ($email->getFrom()[0] ?? null)?->getName(),
                'subject' => (string) $email->getSubject(),
                'text' => (string) $email->getTextBody(),
                'html' => (string) $email->getHtmlBody(),
            ]));
            if (! $reply->successful()) {
                throw new RuntimeException('Hostinger mail answered '.$reply->status().' '.$reply->json('code'));
            }
        } catch (Throwable $e) {
            report($e);
            $this->spare->send($message->getOriginalMessage(), $message->getEnvelope());
        }
    }

    public function __toString(): string
    {
        return 'hostinger://default';
    }
}
