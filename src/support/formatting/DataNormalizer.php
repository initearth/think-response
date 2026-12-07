<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use BackedEnum;
use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkResponse\enums\EnumOutput;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use JsonSerializable;
use think\contract\Arrayable;

final class DataNormalizer
{
    private const int MAX_DEPTH = 64;

    public function __construct(
        private readonly EnumLabeler $labels,
        private readonly ResponseConfig $config,
        private readonly ResponseContext $context
    ) {
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $value
     * @param array<int, true>|null $visited  当前递归路径上已访问的对象 ID 集合，用于检测循环引用
     * @return array<array-key, mixed>|object|bool|int|float|string|null
     */
    public function normalize(
        array|object|bool|int|float|string|null $value,
        int $depth = 0,
        ?array $visited = null
    ): array|object|bool|int|float|string|null {
        if ($depth > self::MAX_DEPTH) {
            throw new ResponseException('Maximum normalization depth exceeded.');
        }

        $visited ??= [];

        if (is_object($value)) {
            $id = spl_object_id($value);
            if (isset($visited[$id])) {
                // 循环引用：对象出现在当前递归路径上，返回 null 打破循环，
                // 行为与 json_encode() 对循环引用的处理一致。
                return null;
            }
            $visited[$id] = true;
        }

        if ($value instanceof BackedEnum) {
            return $this->normalizeEnum($value);
        }

        if ($value instanceof Arrayable) {
            return $this->normalize($value->toArray(), $depth + 1, $visited);
        }

        if ($value instanceof JsonSerializable) {
            $serialized = $value->jsonSerialize();

            if (is_array($serialized) || is_object($serialized) || is_scalar($serialized) || $serialized === null) {
                return $this->normalize($serialized, $depth + 1, $visited);
            }

            throw new ResponseException('Unsupported JSON serialization result.');
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            $array = $value->toArray();
            if (!is_array($array)) {
                throw new ResponseException('toArray() must return an array.');
            }

            return $this->normalize($array, $depth + 1, $visited);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if (!is_array($item) && !is_object($item) && !is_scalar($item) && $item !== null) {
                    throw new ResponseException('Unsupported value in payload.');
                }

                $value[$key] = $this->normalize($item, $depth + 1, $visited);
            }

            return $value;
        }

        if (is_object($value)) {
            // 普通对象按公开属性归一化：保证内部 BackedEnum 也遵循 enum_output，
            // 且与 json_encode() 对普通对象只输出 public 属性的语义一致。
            $properties = get_object_vars($value);
            $normalized = [];
            foreach ($properties as $key => $item) {
                if (!is_array($item) && !is_object($item) && !is_scalar($item) && $item !== null) {
                    throw new ResponseException('Unsupported value in payload.');
                }

                $normalized[$key] = $this->normalize($item, $depth + 1, $visited);
            }

            return $normalized;
        }

        return $value;
    }

    /** @return array<string, mixed>|int|string */
    private function normalizeEnum(BackedEnum $enum): array|int|string
    {
        if ($this->config->enumOutput === EnumOutput::VALUE) {
            return $enum->value;
        }

        $label = EnumLookup::enumDescription($enum, $this->labels, $this->context->locale)
            ?? EnumLookup::fallback($enum);

        if ($this->config->enumOutput === EnumOutput::DESCRIPTION) {
            return $label;
        }

        return ['label' => $label, 'value' => $enum->value];
    }
}
