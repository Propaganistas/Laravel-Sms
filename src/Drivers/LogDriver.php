<?php

namespace Propaganistas\LaravelSms\Drivers;

use Psr\Log\LoggerInterface;
use Propaganistas\LaravelSms\SmsMessage;

class LogDriver extends SmsDriver
{
    public function __construct(
        protected LoggerInterface $logger,
        protected array $config = []
    ) {
        parent::__construct($config);
    }

    protected function performSend(SmsMessage $message, string $recipient): void
    {
        $level = $this->config['level'] ?? 'debug';

        $this->logger->{$level}("[SMS] ($recipient) {$message}");
    }

    public function logger(): LoggerInterface
    {
        return $this->logger;
    }
}
