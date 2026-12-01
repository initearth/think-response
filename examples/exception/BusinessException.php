<?php

declare(strict_types=1);

namespace app\exception;

use Initearth\ThinkResponse\Contracts\ResponsiveException;

final class BusinessException extends \RuntimeException implements ResponsiveException
{
    public function __construct(
        private readonly int $businessCode,
        ?string $message = null
    ) {
        parent::__construct($message ?? '业务处理失败');
    }

    public function responseCode(): int
    {
        return $this->businessCode;
    }

    public function responseMessage(): ?string
    {
        return $this->getMessage();
    }
}
