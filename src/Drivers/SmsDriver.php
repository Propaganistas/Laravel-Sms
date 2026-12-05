<?php

namespace Propaganistas\LaravelSms\Drivers;

use Illuminate\Contracts\Events\Dispatcher;
use InvalidArgumentException;
use OutOfBoundsException;
use Propaganistas\LaravelSms\Events\SmsSending;
use Propaganistas\LaravelSms\Events\SmsSent;
use Propaganistas\LaravelSms\PendingSms;
use Propaganistas\LaravelSms\SmsMessage;

abstract class SmsDriver
{
    protected ?Dispatcher $dispatcher = null;

    public function __construct(
        protected array $config = []
    ) {}

    public function to(string $recipient): PendingSms
    {
        return new PendingSms($this, $recipient);
    }

    final public function send(SmsMessage|string $message, ?string $recipient = null): void
    {
        if (empty($recipient)) {
            throw new InvalidArgumentException('No recipient defined for SMS message');
        }

        $message = is_string($message) ? new SmsMessage($message) : $message;

        $segments = $message->segments();

        if ($segments > $this->maxSegments()) {
            throw new OutOfBoundsException('SMS message exceeds maximum segment limit');
        }

        $event = [
            'recipient' => $recipient,
            'message' => (string) $message,
            'segments' => $segments,
            'cost' => $this->pricePerSegment() * $segments,
        ];

        $this->dispatcher?->dispatch(new SmsSending(...$event));

        $this->performSend($message, $recipient);

        $this->dispatcher?->dispatch(new SmsSent(...$event));
    }

    abstract protected function performSend(SmsMessage $message, string $recipient): void;

    public function pricePerSegment(): float
    {
        return $this->config['segment_price'] ?? 0;
    }

    public function maxSegments(): float
    {
        return INF;
    }

    public function getBalance(): float
    {
        return INF;
    }

    public function withNotifiable($notifiable): static
    {
        return $this;
    }

    public function setDispatcher(Dispatcher $dispatcher)
    {
        $this->dispatcher = $dispatcher;

        return $this;
    }
}
