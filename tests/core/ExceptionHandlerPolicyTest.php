<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use tests\TestCase;

final class ExceptionHandlerPolicyTest extends TestCase
{
    public function testPolicyValues(): void
    {
        self::assertSame('auto', ExceptionHandlerPolicy::AUTO->value);
        self::assertSame('replace', ExceptionHandlerPolicy::REPLACE->value);
        self::assertSame('skip', ExceptionHandlerPolicy::SKIP->value);
    }

    public function testPolicyResolvesFromValue(): void
    {
        self::assertSame(ExceptionHandlerPolicy::AUTO, ExceptionHandlerPolicy::from('auto'));
        self::assertSame(ExceptionHandlerPolicy::REPLACE, ExceptionHandlerPolicy::from('replace'));
        self::assertSame(ExceptionHandlerPolicy::SKIP, ExceptionHandlerPolicy::from('skip'));
    }

    public function testUnknownPolicyIsRejected(): void
    {
        $values = array_map(
            static fn (ExceptionHandlerPolicy $policy): string => $policy->value,
            ExceptionHandlerPolicy::cases()
        );

        self::assertSame(['auto', 'replace', 'skip'], $values);
    }
}
