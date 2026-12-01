<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Support;

use Initearth\ThinkResponse\Support\ConfigValue;
use PHPUnit\Framework\TestCase;

final class ConfigValueTest extends TestCase
{
    public function testBoolNormalizesKnownValues(): void
    {
        self::assertTrue(ConfigValue::bool(true));
        self::assertFalse(ConfigValue::bool(false));
        self::assertTrue(ConfigValue::bool(1));
        self::assertFalse(ConfigValue::bool(0));

        foreach (['1', 'true', 'TRUE', 'on', 'yes'] as $value) {
            self::assertTrue(ConfigValue::bool($value), $value);
        }

        foreach (['0', 'false', 'FALSE', 'off', 'no', ''] as $value) {
            self::assertFalse(ConfigValue::bool($value), $value);
        }
    }

    public function testBoolFallsBackToDefaultForUnknownValues(): void
    {
        self::assertFalse(ConfigValue::bool('maybe'));
        self::assertTrue(ConfigValue::bool('maybe', true));
        self::assertFalse(ConfigValue::bool(null));
        self::assertTrue(ConfigValue::bool(null, true));
        self::assertFalse(ConfigValue::bool([]));
    }

    public function testIntNormalizesNumericStrings(): void
    {
        self::assertSame(200, ConfigValue::int(200));
        self::assertSame(500, ConfigValue::int(' 500 '));
        self::assertSame(0, ConfigValue::int('0'));
        self::assertSame(-1, ConfigValue::int('-1'));
    }

    public function testIntFallsBackToDefaultForInvalidValues(): void
    {
        self::assertNull(ConfigValue::int('abc'));
        self::assertSame(200, ConfigValue::int('abc', 200));
        self::assertNull(ConfigValue::int(null));
        self::assertNull(ConfigValue::int([]));
    }
}
