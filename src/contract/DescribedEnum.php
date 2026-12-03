<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

use Initearth\ThinkEnums\support\i18n\EnumDescriptionResolver;

interface DescribedEnum
{
    public function responseDescription(EnumDescriptionResolver $descriptions, string $locale = 'enums'): ?string;
}
