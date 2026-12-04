<?php

namespace Propaganistas\LaravelSms;

use InvalidArgumentException;
use Propaganistas\LaravelSms\Facades\Sms;

class SmsMessage
{
    private const string GSM7_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ\x1BÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const string GSM7_EXTENDED = '^{}\\[~]|€';

    public function __construct(
        protected string $content
    ) {
        if (preg_match('//u', $content) !== 1) {
            throw new InvalidArgumentException('SMS message content must be valid UTF-8.');
        }
    }

    public function segments(): int
    {
        $characters = preg_split('//u', $this->content, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $septets = 0;

        foreach ($characters as $character) {
            if (str_contains(self::GSM7_BASIC, $character)) {
                $septets++;
            } elseif (str_contains(self::GSM7_EXTENDED, $character)) {
                $septets += 2;
            } else {
                return $this->ucs2Segments($characters);
            }
        }

        $perSegment = $septets <= 160 ? 160 : 153;

        return (int) ceil($septets / $perSegment);
    }

    private function ucs2Segments(array $characters): int
    {
        $units = 0;

        foreach ($characters as $character) {
            $units += strlen($character) === 4 ? 2 : 1;
        }

        $perSegment = $units <= 70 ? 70 : 67;

        return (int) ceil($units / $perSegment);
    }

    public function estimatedCost(?string $mailer = null): float
    {
        return Sms::mailer($mailer)->pricePerSegment() * $this->segments();
    }

    public function exceedsMaxSegments(?string $mailer = null): bool
    {
        return $this->segments() > Sms::mailer($mailer)->maxSegments();
    }

    public function __toString(): string
    {
        return $this->content;
    }
}
