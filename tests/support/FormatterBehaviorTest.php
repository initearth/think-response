<?php

declare(strict_types=1);

namespace tests\support;

use PHPUnit\Framework\TestCase;

final class FormatterBehaviorTest extends TestCase
{
    public function testFormatterKeepsFixedFiveFieldSchema(): void
    {
        $formatter = formatter([], stubTranslationProvider());

        $result = $formatter->format([], 'ok', 200);

        self::assertSame(['status', 'code', 'message', 'data', 'error'], array_keys($result));
        self::assertSame('ok', $result['message']);
        self::assertEquals((object) [], $result['data']);
        self::assertEquals((object) [], $result['error']);
    }

    public function testFormatterResolvesConfiguredMessagesBeforeBuiltInStatusMessages(): void
    {
        $formatter = formatter(
            ['messages' => [200101 => '登录成功']],
            stubTranslationProvider()
        );

        self::assertSame('登录成功', $formatter->format(null, '', 200101)['message']);
    }

    public function testFormatterReadsMessagesFromInjectedTranslationProvider(): void
    {
        $formatter = formatter(
            ['enum' => FormatterTestCode::class],
            stubTranslationProvider('语言包消息')
        );

        self::assertSame('语言包消息', $formatter->format(null, '', 200101)['message']);
    }
}
