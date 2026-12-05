<?php

namespace Propaganistas\LaravelSms\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Propaganistas\LaravelSms\Drivers\SmsDriver;
use Propaganistas\LaravelSms\SmsMessage;
use TypeError;

class SmsMessageTest extends TestCase
{
    #[Test]
    public function it_constructs()
    {
        $message = new SmsMessage('foo');

        $this->assertInstanceOf(SmsMessage::class, $message);
        $this->assertSame('foo', $this->getProtectedProperty($message, 'content'));
    }

    #[Test]
    public function it_doesnt_construct_null()
    {
        $this->expectException(TypeError::class);

        new SmsMessage(null);
    }

    #[Test]
    public function it_doesnt_construct_invalid_utf8()
    {
        $this->expectException(InvalidArgumentException::class);

        new SmsMessage("\xFF");
    }

    #[Test]
    public function it_stringifies()
    {
        $message = new SmsMessage('foo');

        $this->assertSame('foo', (string) $message);
    }

    #[Test]
    public function it_returns_zero_segments_for_empty_content()
    {
        $this->assertSame(0, (new SmsMessage(''))->segments());
    }

    #[Test]
    #[TestWith([1, 'x'])]
    #[TestWith([1, '£'])]
    #[TestWith([1, 'Δ'])]
    public function it_counts_gsm_basic_characters(int $expected, string $content)
    {
        $this->assertSame($expected, (new SmsMessage($content))->segments());
    }

    #[Test]
    public function it_counts_gsm_extended_characters_as_two_septets()
    {
        $this->assertSame(1, (new SmsMessage(str_repeat('^', 80)))->segments());
        $this->assertSame(2, (new SmsMessage(str_repeat('^', 81)))->segments());
    }

    #[Test]
    #[TestWith([1, 160])]
    #[TestWith([2, 161])]
    #[TestWith([2, 306])]
    #[TestWith([3, 307])]
    public function it_counts_segments_at_gsm_boundaries(int $expected, int $length)
    {
        $this->assertSame($expected, (new SmsMessage(str_repeat('x', $length)))->segments());
    }

    #[Test]
    #[TestWith([1, 70])]
    #[TestWith([2, 71])]
    #[TestWith([2, 134])]
    #[TestWith([3, 135])]
    public function it_counts_segments_at_unicode_boundaries(int $expected, int $length)
    {
        $this->assertSame($expected, (new SmsMessage(str_repeat('ह', $length)))->segments());
    }

    #[Test]
    public function it_counts_supplementary_unicode_as_two_utf16_units()
    {
        $this->assertSame(1, (new SmsMessage(str_repeat('🔥', 35)))->segments());
        $this->assertSame(2, (new SmsMessage(str_repeat('🔥', 36)))->segments());
    }

    #[Test]
    public function it_uses_unicode_segments_for_mixed_encodings()
    {
        $this->assertSame(2, (new SmsMessage(str_repeat('x', 69).'🔥'))->segments());
    }

    #[Test]
    public function it_counts_messages_beyond_nine_segments()
    {
        $this->assertSame(10, (new SmsMessage(str_repeat('x', 1530)))->segments());
        $this->assertSame(10, (new SmsMessage(str_repeat('ह', 670)))->segments());
    }

    #[Test]
    public function it_uses_named_and_default_mailers_for_pricing_and_segment_limits()
    {
        $this->app['config']->set('sms.default', 'default');
        $this->app['config']->set('sms.mailers.default', [
            'driver' => 'custom',
            'segment_price' => 0.25,
            'max_segments' => 1,
        ]);
        $this->app['config']->set('sms.mailers.named', [
            'driver' => 'custom',
            'segment_price' => 0.5,
            'max_segments' => 2,
        ]);

        $manager = $this->app['sms.manager'];
        $manager->extend('default', fn (array $config) => new ConfigurableSmsDriver($config));
        $manager->extend('named', fn (array $config) => new ConfigurableSmsDriver($config));

        $message = new SmsMessage(str_repeat('x', 161));

        $this->assertSame(0.5, $message->estimatedCost());
        $this->assertSame(1.0, $message->estimatedCost('named'));
        $this->assertTrue($message->exceedsMaxSegments());
        $this->assertFalse($message->exceedsMaxSegments('named'));
    }
}

class ConfigurableSmsDriver extends SmsDriver
{
    public function maxSegments(): float
    {
        return $this->config['max_segments'] ?? INF;
    }

    protected function performSend(SmsMessage $message, string $recipient): void
    {
        //
    }
}
