<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

final readonly class ExceptionContext
{
    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function __construct(
        public Code $code,
        public string $message,
        public mixed $errors,
        public array $headers,
        public array $options,
    ) {
    }
}
