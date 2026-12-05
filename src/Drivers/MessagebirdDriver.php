<?php

namespace Propaganistas\LaravelSms\Drivers;

use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use MessageBird\Client;
use MessageBird\Objects\Message;
use Propaganistas\LaravelSms\SmsMessage;

class MessagebirdDriver extends SmsDriver
{
    public function __construct(
        protected Client $client,
        protected array $config = []
    ) {
        parent::__construct($config);
    }

    public function maxSegments(): float
    {
        return 12;
    }

    protected function performSend(SmsMessage $message, string $recipient): void
    {
        $messagebird = new Message;
        $messagebird->originator = $this->config['originator'] ?? null;
        $messagebird->recipients = [$recipient];
        $messagebird->body = (string) $message;

        $response = $this->client->messages->create($messagebird);

        $errored = 0;

        foreach ($response->recipients->items as $recipient) {
            if ($recipient->status === 'delivery_failed') {
                Log::error('SMS delivery failed', array_merge(
                    Arr::except((array) $response, ['recipients']),
                    ['recipient' => (array) $recipient]
                ));

                $errored++;
            }
        }

        if ($response->recipients->totalCount === $errored) {
            throw new Exception('SMS delivery failed');
        }
    }

    public function getBalance(): float
    {
        $response = $this->client->balance->read();

        return $response->amount;
    }
}
