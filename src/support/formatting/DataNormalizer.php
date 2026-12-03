<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use BackedEnum;
use Initearth\ThinkEnums\support\i18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\support\ResponseCode;
use Initearth\ThinkResponse\value\ResponseConfig;
use InvalidArgumentException;
use JsonSerializable;
use think\contract\Arrayable;

final class DataNormalizer
{
    private const int MAX_DEPTH = 64;

    public function __construct(
        private readonly EnumDescriptionResolver $descriptions,
        private readonly ResponseConfig $config
    ) {
    }

    private string $enumOutput {
        get => $this->config->enumOutput;
    }

    private string $locale {
        get => $this->config->locale;
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $value
     * @return array<array-key, mixed>|object|bool|int|float|string|null
     */
    public function normalize(
        array|object|bool|int|float|string|null $value,
        int $depth = 0
    ): array|object|bool|int|float|string|null {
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
            $serialized = $value->jsonSerialize();

            if (is_array($serialized) || is_object($serialized) || is_scalar($serialized) || $serialized === null) {
                return $this->normalize($serialized, $depth + 1);
            }

            throw new InvalidArgumentException('Unsupported JSON serialization result.');
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            $array = $value->toArray();
            if (!is_array($array)) {
                throw new InvalidArgumentException('toArray() must return an array.');
            }

            return $this->normalize($array, $depth + 1);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if (!is_array($item) && !is_object($item) && !is_scalar($item) && $item !== null) {
                    throw new InvalidArgumentException('Unsupported value in payload.');
                }

                $value[$key] = $this->normalize($item, $depth + 1);
            }
        }

        return $value;
    }

    /** @return array<string, mixed>|int|string */
    private function normalizeEnum(BackedEnum $enum): array|int|string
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
