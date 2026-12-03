<?php

declare(strict_types=1);

use Initearth\ThinkEnums\support\contracts\TranslationProvider;
use Initearth\ThinkEnums\support\i18n\DescriptionCache;
use Initearth\ThinkEnums\support\i18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\support\formatting\DataNormalizer;
use Initearth\ThinkResponse\support\formatting\MessageResolver;
use Initearth\ThinkResponse\support\formatting\PaginationFormatter;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\ResponseConfig;
use tests\stubs\TranslationProvider as LangStubProvider;
use think\App;
use think\Config;
use think\Container;
use think\Cookie;
use think\Request;

if (!function_exists('translations')) {
    function translations(?TranslationProvider $provider = null): TranslationProvider
    {
        return $provider ?? new LangStubProvider();
    }
}

if (!function_exists('descriptions')) {
    function descriptions(?TranslationProvider $provider = null): EnumDescriptionResolver
    {
        return new EnumDescriptionResolver(translations($provider), new DescriptionCache());
    }
}

if (!function_exists('jsonResponse')) {
    /** @param array<string, mixed> $payload */
    function jsonResponse(array $payload = [], int $code = 200): JsonResponse
    {
        return new JsonResponse(new Cookie(new Request()), $payload, $code);
    }
}

if (!function_exists('formatter')) {
    /** @param array<string, mixed> $config */
    function formatter(array $config = [], ?TranslationProvider $provider = null): Formatter
    {
        $config        = ResponseConfig::fromArray($config);
        $translations  = translations($provider);
        $descriptions  = descriptions($provider);
        $normalizer    = new DataNormalizer($descriptions, $config);
        $messages      = new MessageResolver($config, $translations, $descriptions);
        $pagination    = new PaginationFormatter($normalizer);
        $responses     = new ResponseFactory(new App(sys_get_temp_dir()), $config);

        return new Formatter($config, $messages, $normalizer, $pagination, $responses);
    }
}

if (!function_exists('testApp')) {
    /**
     * @param array<string, mixed> $config
     */
    function testApp(array $config = []): App
    {
        $app = new App(sys_get_temp_dir());

        $configDouble = new class ($config) extends Config {
            /** @param array<string, mixed> $thinkResponse */
            public function __construct(private readonly array $thinkResponse)
            {
                parent::__construct();
            }

            public function get(?string $name = null, mixed $default = null): mixed
            {
                return $name === 'think_response' ? $this->thinkResponse : $default;
            }
        };

        $app->instance('config', $configDouble);
        Container::setInstance($app);

        return $app;
    }
}

if (!function_exists('stubTranslationProvider')) {
    function stubTranslationProvider(?string $translation = null): TranslationProvider
    {
        return new class ($translation) implements TranslationProvider {
            public function __construct(private readonly ?string $translation)
            {
            }

            public function translate(string $key): ?string
            {
                return $this->translation;
            }

            public function cacheKey(): string
            {
                return 'test-provider';
            }

            public function identity(): string
            {
                return self::class;
            }
        };
    }
}
