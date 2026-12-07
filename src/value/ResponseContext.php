<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use Initearth\ThinkResponse\exception\ResponseException;

/**
 * 单次请求使用的响应上下文。
 */
final readonly class ResponseContext
{
    public const string DEFAULT_LOCALE = 'enums';

    public function __construct(public string $locale = self::DEFAULT_LOCALE)
    {
        if (trim($this->locale) === '') {
            throw new ResponseException('response.locale must be a non-empty string.');
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function fromArray(array $context = []): self
    {
        $locale = $context['locale'] ?? self::DEFAULT_LOCALE;
        if (!is_string($locale)) {
            throw new ResponseException('response.locale must be a non-empty string.');
        }

        return new self(trim($locale));
    }
}
