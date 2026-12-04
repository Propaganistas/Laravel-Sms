<?php

namespace Propaganistas\LaravelSms\Tests;

use OutOfBoundsException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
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
    public function it_sets_content()
    {
        $message = new SmsMessage;
        $message->content('foo');

        $this->assertSame('foo', $this->getProtectedProperty($message, 'content'));
    }

    #[Test]
    public function it_stringifies()
    {
        $message = new SmsMessage;
        $message->content('foo');

        $this->assertSame('foo', (string) $message);
    }

    #[Test]
    public function it_detects_unicode()
    {
        $message = new SmsMessage('foo');
        $this->assertFalse($message->hasUnicode());

        $message = new SmsMessage('🔥');
        $this->assertTrue($message->hasUnicode());
    }

    #[Test]
    public function it_detects_when_regular_text_exceeds_the_maximum_length()
    {
        $this->assertFalse((new SmsMessage(str_repeat('x', 1376)))->exceedsMaximumLength());
        $this->assertFalse((new SmsMessage(str_repeat('x', 1377)))->exceedsMaximumLength());
        $this->assertTrue((new SmsMessage(str_repeat('x', 1378)))->exceedsMaximumLength());
    }

    #[Test]
    public function it_detects_when_unicode_text_exceeds_the_maximum_length()
    {
        $this->assertFalse((new SmsMessage(str_repeat('🔥', 602)))->exceedsMaximumLength());
        $this->assertFalse((new SmsMessage(str_repeat('🔥', 603)))->exceedsMaximumLength());
        $this->assertTrue((new SmsMessage(str_repeat('🔥', 604)))->exceedsMaximumLength());
    }

    #[Test]
    public function it_uses_the_unicode_maximum_for_mixed_content()
    {
        $this->assertFalse((new SmsMessage(str_repeat('x', 602).'🔥'))->exceedsMaximumLength());
        $this->assertTrue((new SmsMessage(str_repeat('x', 603).'🔥'))->exceedsMaximumLength());
    }

    #[Test]
    public function it_throws_when_amount_is_requested_above_the_maximum_length()
    {
        $this->expectException(OutOfBoundsException::class);

        (new SmsMessage(str_repeat('x', 1378)))->amount();
    }

    #[Test]
    #[TestWith([0, 0])]
    #[TestWith([1, 160])]
    #[TestWith([2, 306])]
    #[TestWith([3, 459])]
    #[TestWith([4, 612])]
    #[TestWith([5, 765])]
    #[TestWith([6, 918])]
    #[TestWith([7, 1071])]
    #[TestWith([8, 1224])]
    #[TestWith([9, 1377])]
    public function it_returns_amount_of_sms_for_plain_text(int $expected, int $length)
    {
        $message = new SmsMessage(str_repeat('x', $length));
        $this->assertSame($expected, $message->amount());

        if ($expected < 9) {
            $message = new SmsMessage(str_repeat('x', $length + 1));
            $this->assertSame($expected + 1, $message->amount());
        }
    }

    #[Test]
    #[TestWith([0, 0])]
    #[TestWith([1, 70])]
    #[TestWith([2, 134])]
    #[TestWith([3, 201])]
    #[TestWith([4, 268])]
    #[TestWith([5, 335])]
    #[TestWith([6, 402])]
    #[TestWith([7, 469])]
    #[TestWith([8, 536])]
    #[TestWith([9, 603])]
    public function it_returns_amount_of_sms_for_unicode_text(int $expected, int $length)
    {
        $message = new SmsMessage(str_repeat('🔥', $length));
        $this->assertSame($expected, $message->amount());

        if ($expected < 9) {
            $message = new SmsMessage(str_repeat('🔥', $length + 1));
            $this->assertSame($expected + 1, $message->amount());
        }
    }
}
