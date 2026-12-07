<?php

declare(strict_types=1);

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\support\formatting\DataNormalizer;
use Initearth\ThinkResponse\support\formatting\MessageResolver;
use Initearth\ThinkResponse\support\formatting\PaginationFormatter;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\support\TemplateView;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use think\App;
use think\Config;
use think\Container;
use think\Cookie;
use think\Lang;
use think\Request;
use think\response\View as ViewResponse;

if (!function_exists('make_labels')) {
    function make_labels(?EnumLabeler $labeler = null): EnumLabeler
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

        return new EnumI18n($lang, __DIR__ . '/lang');
    }
}

if (!function_exists('format_code')) {
    function format_code(BackedEnum|int $code, string $policy = 'strict'): Code
    {
        return Code::parse($code, CodePolicy::from($policy));
    }
}

if (!function_exists('create_json_response')) {
    /** @param array<string, mixed> $payload */
    function create_json_response(array $payload = [], int $code = 200): JsonResponse
    {
        return new JsonResponse(new Cookie(new Request()), $payload, $code);
    }
}

if (!function_exists('create_html_response')) {
    function create_html_response(string $template = '', int $code = 200): ViewResponse
    {
        $app  = new App(sys_get_temp_dir());
        $view = new TemplateView($app, ['view_path' => dirname(__DIR__) . '/resources' . DIRECTORY_SEPARATOR]);

        return new ViewResponse(new Cookie(new Request()), $view, $template, $code);
    }
}

if (!function_exists('make_formatter')) {
    /** @param array<string, mixed> $config */
    function make_formatter(array $config = [], ?EnumLabeler $labeler = null): Formatter
    {
        $responseConfig = ResponseConfig::fromArray($config);
        $labels         = make_labels($labeler);
        $context        = new ResponseContext();
        $normalizer     = new DataNormalizer($labels, $responseConfig, $context);
        $messages       = new MessageResolver($responseConfig, $labels, $context);
        $pagination     = new PaginationFormatter($normalizer);

        return new Formatter($messages, $normalizer, $pagination);
    }
}

if (!function_exists('api_response')) {
    /** @param array<string, mixed> $config */
    function api_response(array $config = [], ?EnumLabeler $labeler = null): Response
    {
        $responseConfig = ResponseConfig::fromArray($config);
        $labels         = make_labels($labeler);
        $context        = new ResponseContext();
        $normalizer     = new DataNormalizer($labels, $responseConfig, $context);
        $messages       = new MessageResolver($responseConfig, $labels, $context);
        $pagination     = new PaginationFormatter($normalizer);

        return new Response(
            new Formatter($messages, $normalizer, $pagination),
            new ResponseFactory(new App(sys_get_temp_dir()), $responseConfig),
            $responseConfig
        );
    }
}

if (!function_exists('create_test_app')) {
    /**
     * @param array<string, mixed> $config
     */
    function create_test_app(array $config = []): App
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
                if ($name === null) {
                    return ['think_response' => $this->thinkResponse];
                }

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

if (!function_exists('stub_labeler')) {
    function stub_labeler(?string $label = null): EnumLabeler
    {
        return new class ($label) implements EnumLabeler {
            public function __construct(private readonly ?string $label)
            {
            }

            public function tryLabel(BackedEnum $case, string $group = 'enums'): ?string
            {
                return $this->label;
            }
        };
    }
}

if (!function_exists('labeler_for')) {
    /**
     * @param array<class-string, array<string, string>> $map
     */
    function labeler_for(array $map): EnumLabeler
    {
        return new class ($map) implements EnumLabeler {
            /** @param array<class-string, array<string, string>> $map */
            public function __construct(private readonly array $map)
            {
            }

            public function tryLabel(BackedEnum $case, string $group = 'enums'): ?string
            {
                return $this->map[$case::class][$case->name] ?? null;
            }
        };
    }
}

if (!function_exists('throwing_labeler')) {
    /**
     * 模拟严格缺文案模式：读取文案时直接抛出异常。
     */
    function throwing_labeler(): EnumLabeler
    {
        return new class () implements EnumLabeler {
            public function tryLabel(BackedEnum $case, string $group = 'enums'): ?string
            {
                throw new RuntimeException('Missing label for ' . $case::class . '::' . $case->name);
            }
        };
    }
}
