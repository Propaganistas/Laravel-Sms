<?php

namespace Propaganistas\LaravelSms\Tests\Testing;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use Propaganistas\LaravelSms\Drivers\ArrayDriver;
use Propaganistas\LaravelSms\Drivers\SmsDriver;
use Propaganistas\LaravelSms\Facades\Sms;
use Propaganistas\LaravelSms\SmsMessage;
use Propaganistas\LaravelSms\Testing\SmsFake;
use Propaganistas\LaravelSms\Tests\TestCase;

class SmsFakeTest extends TestCase
{
    #[Test]
    public function it_uses_array_drivers()
    {
        $fake = $this->app->make(SmsFake::class);

        $this->assertInstanceOf(ArrayDriver::class, $this->getProtectedProperty($fake, 'mailer'));
    }

    #[Test]
    public function it_uses_fake_mailer_for_message_calculations_and_named_sends()
    {
        $this->app['config']->set('sms.default', 'restricted');
        $this->app['config']->set('sms.mailers.restricted', [
            'driver' => 'restricted',
            'segment_price' => 5.0,
            'max_segments' => 1,
        ]);
        $this->app['config']->set('sms.mailers.array.segment_price', 0.25);

        $this->app['sms.manager']->extend('restricted', fn (array $config) => new RestrictedSmsDriver($config));

        $fake = Sms::fake();

        $message = new SmsMessage(str_repeat('x', 161));

        $this->assertSame(0.5, $message->estimatedCost());
        $this->assertSame(0.5, $message->estimatedCost('unconfigured'));
        $this->assertFalse($message->exceedsMaxSegments());
        $this->assertFalse($message->exceedsMaxSegments('unconfigured'));

        Sms::mailer('unconfigured')->to('0123')->send($message);

        $fake->assertSent();
    }

    #[Test]
    public function it_asserts_sent_true()
    {
        $fake = Sms::fake();
        $fake->to('0123')->send('foo');

        $fake->assertSent();
    }

    #[Test]
    public function it_preserves_message_objects_when_sending()
    {
        $fake = Sms::fake();
        $message = new SmsMessage('foo');

        $fake->to('0123')->send($message);

        $this->assertSame($message, $fake->sent(fn () => true)->first()['message']);
    }

    #[Test]
    public function it_asserts_sent_false()
    {
        $this->expectException(ExpectationFailedException::class);

        $fake = Sms::fake();

        $fake->assertSent();
    }

    #[Test]
    public function it_asserts_sent_with_callback_true()
    {
        $fake = Sms::fake();
        $fake->to('0123')->send('foo');

        $fake->assertSent(function ($recipient, SmsMessage $message) {
            return $recipient === '0123' && (string) $message === 'foo';
        });
    }

    #[Test]
    public function it_asserts_sent_with_callback_false()
    {
        $this->expectException(ExpectationFailedException::class);

        $fake = Sms::fake();
        $fake->to('0123')->send('bar');

        $fake->assertSent(function ($recipient, SmsMessage $message) {
            return $recipient === '0123' && (string) $message === 'foo';
        });
    }

    #[Test]
    public function it_asserts_sent_times_true()
    {
        $fake = Sms::fake();
        $fake->to('0123')->send('foo');
        $fake->to('0123')->send('foo');

        $fake->assertSentTimes(function ($recipient, SmsMessage $message) {
            return $recipient === '0123' && (string) $message === 'foo';
        }, 2);
    }

    #[Test]
    public function it_asserts_sent_times_false()
    {
        $this->expectException(ExpectationFailedException::class);

        $fake = Sms::fake();
        $fake->to('0123')->send('bar');

        $fake->assertSent(function ($recipient, SmsMessage $message) {
            return $recipient === '0123' && (string) $message === 'foo';
        }, 2);
    }

    #[Test]
    public function it_asserts_not_sent_true()
    {
        $fake = Sms::fake();
        $fake->to('0123')->send('bar');

        $fake->assertNotSent(function ($recipient, SmsMessage $message) {
            return $recipient === '0123' && (string) $message === 'foo';
        });
    }

    #[Test]
    public function it_asserts_not_sent_false()
    {
        $this->expectException(ExpectationFailedException::class);

        $fake = Sms::fake();
        $fake->to('0123')->send('foo');

        $fake->assertNotSent(function ($recipient, SmsMessage $message) {
            return $recipient === '0123' && (string) $message === 'foo';
        });
    }

    #[Test]
    public function it_asserts_nothing_sent_true()
    {
        $fake = Sms::fake();

        $fake->assertNothingSent();
    }

    #[Test]
    public function it_asserts_nothing_sent_false()
    {
        $this->expectException(ExpectationFailedException::class);

        $fake = Sms::fake();
        $fake->to('0123')->send('foo');

        $fake->assertNothingSent();
    }
}

class RestrictedSmsDriver extends SmsDriver
{
    public function maxSegments(): float
    {
        return $this->config['max_segments'];
    }

    protected function performSend(SmsMessage $message, string $recipient): void
    {
        //
    }
}
