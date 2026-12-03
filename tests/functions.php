<?php

declare(strict_types=1);

use Initearth\ThinkEnums\EnumI18n;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\EnumLabelerAdapter;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\support\formatting\DataNormalizer;
use Initearth\ThinkResponse\support\formatting\MessageResolver;
use Initearth\ThinkResponse\support\formatting\PaginationFormatter;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\Config;
use think\Container;
use think\Cookie;
use think\Lang;
use think\Request;

if (!function_exists('labels')) {
    function labels(?EnumLabeler $labeler = null): EnumLabeler
    {
        if ($labeler !== null) {
            return $labeler;
        }

        $container = Container::getInstance();
        if ($container->bound('lang')) {
            /** @var Lang $lang */
            $lang = $container->make('lang');
        } else {
            $lang = new Lang(new App(sys_get_temp_dir()));
            $lang->setLangSet('zh-cn');
            $container->instance('lang', $lang);
        }

        return new EnumLabelerAdapter(new EnumI18n($lang, __DIR__ . '/lang'));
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
    function formatter(array $config = [], ?EnumLabeler $labeler = null): Formatter
    {
        $config       = ResponseConfig::fromArray($config);
        $labels       = labels($labeler);
        $normalizer   = new DataNormalizer($labels, $config);
        $messages     = new MessageResolver($config, $labels);
        $pagination   = new PaginationFormatter($normalizer);
        $responses    = new ResponseFactory(new App(sys_get_temp_dir()));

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
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');
        $app->instance('lang', $lang);
        Container::setInstance($app);

        return $app;
    }
}

if (!function_exists('stubLabeler')) {
    function stubLabeler(?string $label = null): EnumLabeler
    {
        return new class ($label) implements EnumLabeler {
            public function __construct(private readonly ?string $label)
            {
            }

            public function label(BackedEnum $case, string $locale = 'enums'): ?string
            {
                return $this->label;
            }
        };
    }
}

if (!function_exists('labelerFor')) {
    /**
     * @param array<class-string, array<string, string>> $map
     */
    function labelerFor(array $map): EnumLabeler
    {
        return new class ($map) implements EnumLabeler {
            /** @param array<class-string, array<string, string>> $map */
            public function __construct(private readonly array $map)
            {
            }

            public function label(BackedEnum $case, string $locale = 'enums'): ?string
            {
                return $this->map[$case::class][$case->name] ?? null;
            }
        };
    }
}
