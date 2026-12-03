<?php

declare(strict_types=1);

namespace tests\support;

use Initearth\ThinkEnums\support\contracts\EnhancedEnum;
use Initearth\ThinkEnums\support\traits\EnumEnhance;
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
        $formatter = formatter();

        self::assertSame('ready', $formatter->format(OutputCode::Ready)['data']);
    }

    public function testDescriptionStrategy(): void
    {
        $formatter = formatter(['enum_output' => 'description']);

        self::assertSame('Ready', $formatter->format(OutputCode::Ready)['data']);
    }

    public function testLabelValueStrategy(): void
    {
        $formatter = formatter(['enum_output' => 'label_value']);

        self::assertSame(
            ['label' => 'Ready', 'value' => 'ready'],
            $formatter->format(OutputCode::Ready)['data']
        );
    }
}
