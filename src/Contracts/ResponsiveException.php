<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

interface ResponsiveException
{
    public function responseCode(): int;

    public function responseMessage(): ?string;
}
