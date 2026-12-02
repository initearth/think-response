<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;

interface DescribedEnum
{
    public function responseDescription(EnumDescriptionResolver $descriptions, string $locale = 'enums'): ?string;
}
