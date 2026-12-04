<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use BackedEnum;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\EnumOutput;
use Initearth\ThinkResponse\support\ConfigArray;
use InvalidArgumentException;

final readonly class ResponseConfig
{
    private const array ALLOWED_KEYS = [
        'enum', 'locale', 'code_policy', 'enum_output', 'template_path',
        'messages', 'default_message', 'exception',
    ];

    /**
     * @param list<class-string<BackedEnum>> $enums
     * @param array<int|string, mixed>       $messages
     * @param array<string, mixed>           $defaultMessages
     */
    private function __construct(
        public CodePolicy $codePolicy,
        public array $enums,
        public string $locale,
        public EnumOutput $enumOutput,
        public string $templatePath,
        public array $messages,
        public array $defaultMessages,
        public ExceptionConfig $exception,
    ) {
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config = []): self
    {
        foreach ($config as $key => $_) {
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown response config key: %s', $key));
            }
        }

        $defaults = require dirname(__DIR__) . '/config/think_response.php';
        $defaults = is_array($defaults) ? ConfigArray::stringKeys($defaults) : [];

        $rawException = $config['exception'] ?? null;
        if ($rawException !== null && !is_array($rawException)) {
            throw new InvalidArgumentException('response.exception must be an array.');
        }

        $exceptionConfig = is_array($rawException) ? ConfigArray::stringKeys($rawException) : [];

        $mergeable = $config;
        unset($mergeable['exception']);
        $source = ConfigArray::stringKeys(array_replace_recursive($defaults, $mergeable));
        $source['exception'] = $exceptionConfig;

        $policyValue = $source['code_policy'] ?? 'strict';
        if (!is_string($policyValue) || CodePolicy::tryFrom($policyValue) === null) {
            throw new InvalidArgumentException('response.code_policy must be strict or coerce.');
        }
        $codePolicy = CodePolicy::from($policyValue);

        $enumConfig = $source['enum'] ?? null;
        if (!is_array($enumConfig) && !is_string($enumConfig) && $enumConfig !== null) {
            throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
        }
        $enums = self::enums($enumConfig);

        $configuredLocale = $source['locale'] ?? '';
        if (!is_string($configuredLocale) || trim($configuredLocale) === '') {
            throw new InvalidArgumentException('response.locale must be a non-empty string.');
        }
        $locale = trim($configuredLocale);

        $outputValue = $source['enum_output'] ?? 'value';
        $enumOutput = EnumOutput::tryFrom(is_string($outputValue) ? $outputValue : '');
        if ($enumOutput === null) {
            throw new InvalidArgumentException('response.enum_output must be value, description or label_value.');
        }

        $templatePathValue = $source['template_path'] ?? '';
        if (!is_string($templatePathValue)) {
            throw new InvalidArgumentException('response.template_path must be a string.');
        }
        $templatePath = trim($templatePathValue);

        $messages = $source['messages'] ?? [];
        if (!is_array($messages)) {
            $messages = [];
        }

        $defaultMessages = $source['default_message'] ?? [];
        $defaultMessages = is_array($defaultMessages) ? ConfigArray::stringKeys($defaultMessages) : [];

        return new self(
            $codePolicy,
            $enums,
            $locale,
            $enumOutput,
            $templatePath,
            $messages,
            $defaultMessages,
            ExceptionConfig::fromArray(
                $exceptionConfig,
                $codePolicy,
                ConfigArray::stringKeys(is_array($defaults['exception'] ?? null) ? $defaults['exception'] : [])
            )
        );
    }

    /**
     * @param array<array-key, mixed>|string|null $configured
     * @return list<class-string<BackedEnum>>
     */
    private static function enums(array|string|null $configured): array
    {
        if ($configured === null) {
            return [];
        }

        $classes = is_array($configured) && array_is_list($configured)
            ? $configured
            : (is_array($configured) ? [] : [$configured]);

        if (is_array($configured) && !array_is_list($configured)) {
            throw new InvalidArgumentException('response.enum must be a list of backed enum classes.');
        }

        foreach ($classes as $class) {
            if (!is_string($class) || !enum_exists($class) || !is_subclass_of($class, BackedEnum::class)) {
                throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
            }
        }

        /** @var list<class-string<BackedEnum>> $classes */
        return $classes;
    }
}
