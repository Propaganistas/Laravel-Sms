<?php

namespace Propaganistas\LaravelSms\Tests\Drivers;

use Exception;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Propaganistas\LaravelSms\Drivers\SmsDriver;
use Propaganistas\LaravelSms\Events\SmsSending;
use Propaganistas\LaravelSms\Events\SmsSent;
use Propaganistas\LaravelSms\Tests\TestCase;

class SmsDriverTest extends TestCase
{
    #[Test]
    public function it_sets_recipient()
    {
        $driver = new SucceedingDriver;
        $driver->to('0123');

        $this->assertSame('0123', $this->getProtectedProperty($driver, 'recipient'));
    }

    #[Test]
    public function it_throws_when_sending_without_recipient()
    {
        $this->expectException(InvalidArgumentException::class);

        $driver = new SucceedingDriver;
        $driver->send('foo');
    }

    #[Test]
    public function it_sets_dispatcher()
    {
        Event::fake();
        $dispatcher = Event::getFacadeRoot();

        $driver = new SucceedingDriver;

        $this->assertNull($this->getProtectedProperty($driver, 'dispatcher'));
        $driver->setDispatcher($dispatcher);
        $this->assertSame($dispatcher, $this->getProtectedProperty($driver, 'dispatcher'));
    }

    #[Test]
    public function it_dispatches_sending_event_before_send()
    {
        Event::fake();

        $driver = new FailingDriver(['driver' => 'unconfigured', 'segment_price' => 0.75]);
        $driver->setDispatcher(Event::getFacadeRoot());

        $exception = null;

        try {
            $driver->to('0123')->send(str_repeat('🔥', 100));
        } catch (Exception $e) {
            $exception = $e;
        }

        $this->assertInstanceOf(Exception::class, $exception);

        Event::assertDispatched(SmsSending::class, function (SmsSending $event) {
            return $event->recipient === '0123'
                && $event->message === str_repeat('🔥', 100)
                && $event->segments === 3
                && $event->cost === 2.25;
        });

        Event::assertNotDispatched(SmsSent::class);
    }

    #[Test]
    public function it_dispatches_sent_event_after_send()
    {
        Event::fake();

        $driver = new SucceedingDriver(['driver' => 'unconfigured', 'segment_price' => 0.75]);
        $driver->setDispatcher(Event::getFacadeRoot());

        $driver->to('0123')->send(str_repeat('🔥', 100));

        Event::assertDispatched(SmsSent::class, function (SmsSent $event) {
            return $event->recipient === '0123'
                && $event->message === str_repeat('🔥', 100)
                && $event->segments === 3
                && $event->cost === 2.25;
        });
    }

    #[Test]
    public function it_returns_segment_price()
    {
        $driver = new SucceedingDriver;
        $this->assertSame(0.0, $driver->pricePerSegment());

        $driver = new SucceedingDriver(['segment_price' => 0.5]);
        $this->assertSame(0.5, $driver->pricePerSegment());
    }

    #[Test]
    public function it_returns_default_inf_balance()
    {
        $driver = new SucceedingDriver;
        $this->assertSame(INF, $driver->getBalance());
    }

    #[Test]
    public function it_exposes_a_with_notifiable_method_for_use_in_notification_channel()
    {
        $driver = new SucceedingDriver;

        $this->assertTrue(method_exists($driver, 'withNotifiable'));
    }
}

class FailingDriver extends SmsDriver
{
    protected function performSend(): void
    {
        throw new Exception;
    }
}

class SucceedingDriver extends SmsDriver
{
    protected function performSend(): void
    {
        //
    }
}
