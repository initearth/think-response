<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

/**
 * 异常映射中的 error 三态：未提供、显式 null、显式值。
 *
 * @internal
 */
final readonly class ExceptionError
{
    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $value
     */
    private function __construct(
        public bool $present,
        public array|object|bool|int|float|string|null $value,
    ) {
    }

    public static function absent(): self
    {
        return new self(false, null);
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $value
     */
    public static function present(array|object|bool|int|float|string|null $value): self
    {
        return new self(true, $value);
    }
}
