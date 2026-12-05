<?php

namespace Propaganistas\LaravelSms\Tests\Drivers;

use Exception;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Propaganistas\LaravelSms\Drivers\ArrayDriver;
use Propaganistas\LaravelSms\Drivers\SmsDriver;
use Propaganistas\LaravelSms\Events\SmsSending;
use Propaganistas\LaravelSms\Events\SmsSent;
use Propaganistas\LaravelSms\SmsMessage;
use Propaganistas\LaravelSms\Tests\TestCase;

class SmsDriverTest extends TestCase
{
    #[Test]
    public function it_keeps_recipient_for_each_pending_send()
    {
        $driver = new ArrayDriver;
        $first = $driver->to('0123');
        $second = $driver->to('45678');

        $first->send('first');
        $second->send('second');

        $messages = $driver->messages()->all();

        $this->assertSame('0123', $messages[0]['recipient']);
        $this->assertSame('first', (string) $messages[0]['message']);
        $this->assertSame('45678', $messages[1]['recipient']);
        $this->assertSame('second', (string) $messages[1]['message']);
    }

    #[Test]
    public function it_preserves_outer_send_when_sending_event_triggers_nested_send()
    {
        $driver = new SucceedingDriver;
        $dispatcher = new Dispatcher($this->app);
        $nested = false;
        $sentEvents = [];

        $dispatcher->listen(SmsSending::class, function () use (&$nested, $driver) {
            if (! $nested) {
                $nested = true;
                $driver->to('45678')->send('nested');
            }
        });
        $dispatcher->listen(SmsSent::class, function (SmsSent $event) use (&$sentEvents) {
            $sentEvents[] = [$event->recipient, $event->message];
        });
        $driver->setDispatcher($dispatcher);

        $driver->to('0123')->send('outer');

        $sentMessages = array_map(fn (array $send) => [
            'recipient' => $send['recipient'],
            'message' => (string) $send['message'],
        ], $driver->sent);

        $this->assertSame([
            ['recipient' => '45678', 'message' => 'nested'],
            ['recipient' => '0123', 'message' => 'outer'],
        ], $sentMessages);
        $this->assertSame([
            ['45678', 'nested'],
            ['0123', 'outer'],
        ], $sentEvents);
    }

    #[Test]
    public function it_throws_when_sending_without_recipient()
    {
        $this->expectException(InvalidArgumentException::class);

        $driver = new SucceedingDriver;
        $driver->send('foo');
    }

    #[Test]
    public function it_throws_when_sending_with_empty_recipient()
    {
        $this->expectException(InvalidArgumentException::class);

        (new SucceedingDriver)->to('')->send('foo');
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
    protected function performSend(SmsMessage $message, string $recipient): void
    {
        throw new Exception;
    }
}

class SucceedingDriver extends SmsDriver
{
    public array $sent = [];

    protected function performSend(SmsMessage $message, string $recipient): void
    {
        $this->sent[] = compact('message', 'recipient');
    }
}
