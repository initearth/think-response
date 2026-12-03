<?php

declare(strict_types=1);

namespace tests\support;

use PHPUnit\Framework\TestCase;

final class FormatterBehaviorTest extends TestCase
{
    public function testFormatterKeepsFixedFiveFieldSchema(): void
    {
        $make_formatter = make_formatter([], stub_labeler());

        $result = $make_formatter->format(format_code(200), 'ok', []);

        self::assertSame(['status', 'code', 'message', 'data', 'error'], array_keys($result));
        self::assertSame('ok', $result['message']);
        self::assertEquals((object) [], $result['data']);
        self::assertEquals((object) [], $result['error']);
    }

    public function testFormatterResolvesConfiguredMessagesBeforeBuiltInStatusMessages(): void
    {
        $make_formatter = make_formatter(
            ['messages' => [200101 => '登录成功']],
            stub_labeler()
        );

        self::assertSame('登录成功', $make_formatter->format(format_code(200101), '', null)['message']);
    }

    public function testFormatterReadsMessagesFromInjectedLabeler(): void
    {
        $make_formatter = make_formatter(
            ['enum' => FormatterTestCode::class],
            stub_labeler('语言包消息')
        );

        self::assertSame('语言包消息', $make_formatter->format(format_code(200101), '', null)['message']);
    }
}
