<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Support;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;
use Initearth\ThinkResponse\Support\Formatter;
use Initearth\ThinkResponse\Value\ResponseConfig;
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
        $formatter = new Formatter(ResponseConfig::fromArray());

        self::assertSame('ready', $formatter->format(OutputCode::Ready)['data']);
    }

    public function testDescriptionStrategy(): void
    {
        $formatter = new Formatter(ResponseConfig::fromArray(['enum_output' => 'description']));

        self::assertSame('Ready', $formatter->format(OutputCode::Ready)['data']);
    }

    public function testLabelValueStrategy(): void
    {
        $formatter = new Formatter(ResponseConfig::fromArray(['enum_output' => 'label_value']));

        self::assertSame(
            ['label' => 'Ready', 'value' => 'ready'],
            $formatter->format(OutputCode::Ready)['data']
        );
    }
}
