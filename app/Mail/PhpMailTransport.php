<?php

namespace App\Mail;

use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail with PHP's mail(), which the host relays from this domain. Used because the shared host
 * blocks proc_open (so Laravel's sendmail mailer cannot run) and SMTP would need the mailbox password
 * stored in the app.
 */
class PhpMailTransport extends AbstractTransport
{
    public function __construct(private readonly ?string $envelopeSender = null)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $to = implode(', ', array_map(fn (Address $a): string => $a->toString(), $email->getTo()));
        $subject = (string) $email->getSubject();
        if (preg_match('/[^\x20-\x7E]/', $subject)) {
            $subject = '=?UTF-8?B?'.base64_encode($subject).'?=';
        }

        $clone = clone $email;
        $clone->getHeaders()->remove('To');
        $clone->getHeaders()->remove('Subject');
        $clone->getHeaders()->remove('Bcc');

        $raw = $clone->toString();
        [$headers, $body] = explode("\r\n\r\n", $raw, 2) + [1 => ''];

        $sender = $this->envelopeSender ?: ($email->getFrom()[0] ?? null)?->getAddress();
        $params = $sender && filter_var($sender, FILTER_VALIDATE_EMAIL) ? '-f'.$sender : '';

        if (! mail($to, $subject, $body, $headers, $params)) {
            throw new RuntimeException('PHP mail() did not accept the message.');
        }
    }

    public function __toString(): string
    {
        return 'phpmail://default';
    }
}
