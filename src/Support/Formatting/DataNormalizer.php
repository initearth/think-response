<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support\Formatting;

use BackedEnum;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Support\ResponseCode;
use InvalidArgumentException;
use JsonSerializable;
use think\contract\Arrayable;

final class DataNormalizer
{
    private const int MAX_DEPTH = 64;

    public function __construct(
        private readonly EnumDescriptionResolver $descriptions,
        private readonly string $enumOutput = 'value',
        private readonly string $locale = 'enums'
    ) {
    }

    public function normalize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('Maximum normalization depth exceeded.');
        }

        if ($value instanceof BackedEnum) {
            return $this->normalizeEnum($value);
        }

        if ($value instanceof Arrayable) {
            return $this->normalize($value->toArray(), $depth + 1);
        }

        if ($value instanceof JsonSerializable) {
            return $this->normalize($value->jsonSerialize(), $depth + 1);
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            return $this->normalize($value->toArray(), $depth + 1);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->normalize($item, $depth + 1);
            }
        }

        return $value;
    }

    private function normalizeEnum(BackedEnum $enum): mixed
    {
        if ($this->enumOutput === 'value') {
            return $enum->value;
        }

        $label = ResponseCode::enumDescription($enum, $this->descriptions, $this->locale)
            ?? EnumDescriptionResolver::fallback($enum);

        if ($this->enumOutput === 'description') {
            return $label;
        }

        return ['label' => $label, 'value' => $enum->value];
    }
}
