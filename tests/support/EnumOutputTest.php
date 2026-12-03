<?php

declare(strict_types=1);

namespace tests\support;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;
use PHPUnit\Framework\TestCase;

enum OutputCode: string implements EnhancedEnum
{
    use EnumEnhance;

    case Ready = 'ready';
}

final class EnumOutputTest extends TestCase
{
    public function testDefaultOutputsBackingValue(): void
    {
        $make_formatter = make_formatter();

        self::assertSame('ready', $make_formatter->format(format_code(200), '', OutputCode::Ready)['data']);
    }

    public function testDescriptionStrategy(): void
    {
        $make_formatter = make_formatter(['enum_output' => 'description']);

        self::assertSame('Ready', $make_formatter->format(format_code(200), '', OutputCode::Ready)['data']);
    }

    public function testLabelValueStrategy(): void
    {
        $make_formatter = make_formatter(['enum_output' => 'label_value']);

        self::assertSame(
            ['label' => 'Ready', 'value' => 'ready'],
            $make_formatter->format(format_code(200), '', OutputCode::Ready)['data']
        );
    }
}
