<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

final readonly class ExceptionContext
{
    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function __construct(
        public Code $code,
        public string $message,
        public array|object|bool|int|float|string|null $errors,
        public array $headers,
        public array $options,
    ) {
    }
}
