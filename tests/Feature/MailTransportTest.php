<?php

namespace Tests\Feature;

use App\Mail\HostingerMailTransport;
use App\Mail\PhpMailTransport;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class MailTransportTest extends TestCase
{
    public function test_mail_goes_through_the_mailbox_and_falls_back_when_the_service_is_down(): void
    {
        $spare = new class extends PhpMailTransport
        {
            public int $sent = 0;

            protected function doSend(\Symfony\Component\Mailer\SentMessage $message): void
            {
                $this->sent++;
            }
        };
        $mail = (new Email)->from('arj@example.com')->to('buyer@example.com')->subject('Unlocked')->text('Play here');
        $transport = new HostingerMailTransport('BOX', 'KEY', $spare);

        Http::fakeSequence()->push('', 204)->push(['code' => 'ERR_DOWN'], 503);
        $transport->send($mail);
        $this->assertSame(0, $spare->sent);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/mailboxes/BOX/send') && $r['to'] === ['buyer@example.com'] && $r['text'] === 'Play here' && $r->hasHeader('Authorization', 'Bearer KEY'));

        $transport->send($mail);
        $this->assertSame(1, $spare->sent);
    }
}
