<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

interface DescribedEnum
{
    public function responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string;
}
