<?php

namespace Propaganistas\LaravelSms;

use Propaganistas\LaravelSms\Drivers\SmsDriver;

class PendingSms
{
    public function __construct(
        protected SmsDriver $driver,
        protected string $recipient
    ) {}

    public function send(SmsMessage|string $message): void
    {
        $this->driver->send($message, $this->recipient);
    }

    public function __call($method, $parameters)
    {
        $result = $this->driver->{$method}(...$parameters);

        return $result === $this->driver ? $this : $result;
    }
}