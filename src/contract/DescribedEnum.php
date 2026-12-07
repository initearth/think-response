<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

use Initearth\ThinkEnums\contract\EnumLabeler;

interface DescribedEnum
{
    public function responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string;
}
