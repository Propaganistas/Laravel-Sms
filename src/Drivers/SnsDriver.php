<?php

namespace Propaganistas\LaravelSms\Drivers;

use Aws\Exception\AwsException;
use Aws\Sns\SnsClient;
use Exception;
use Illuminate\Support\Facades\Log;
use Propaganistas\LaravelSms\SmsMessage;

class SnsDriver extends SmsDriver
{
    public function __construct(
        protected SnsClient $client,
        protected array $config = []
    ) {
        parent::__construct($config);
    }

    public function maxSegments(): float
    {
        return 10;
    }

    protected function performSend(SmsMessage $message, string $recipient): void
    {
        $attributes = [
            'AWS.SNS.SMS.SMSType' => [
                'DataType' => 'String',
                'StringValue' => 'Transactional',
            ],
        ];

        if (! empty($this->config['sender_id'])) {
            $attributes += [
                'AWS.SNS.SMS.SenderID' => [
                    'DataType' => 'String',
                    'StringValue' => $this->config['sender_id'],
                ],
            ];
        }

        try {
            $this->client->publish([
                'Message' => (string) $message,
                'PhoneNumber' => $recipient,
                'MessageAttributes' => $attributes,
            ]);
        } catch (AwsException $e) {
            Log::error('SMS delivery failed', array_merge([
                'error' => $e->getMessage(),
                'aws_error' => $e->getAwsErrorMessage(),
                'aws_error_code' => $e->getAwsErrorCode(),
                'aws_error_type' => $e->getAwsErrorType(),
                'recipient' => $recipient,
            ]));

            throw new Exception('SMS delivery failed');
        }
    }
}
