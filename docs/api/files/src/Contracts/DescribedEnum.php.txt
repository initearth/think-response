<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

interface DescribedEnum
{
    public function responseDescription(string $locale = 'enums'): ?string;
}
