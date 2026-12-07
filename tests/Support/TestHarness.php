<?php

declare(strict_types=1);

namespace tests\Support;

use BackedEnum;
use FilesystemIterator;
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
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use think\App;
use think\Config;
use think\Container;
use think\Cookie;
use think\Lang;
use think\Request;
use think\response\View as ViewResponse;

/**
 * 测试夹具的唯一装配入口。
 *
 * 全局函数仅保留为兼容封装，新增测试应通过 TestCase 的实例方法使用本类。
 */
final class TestHarness
{
    public static function resetContainer(): void
    {
        Container::setInstance(new Container());
        $app = new App(dirname(__DIR__, 2));
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');
        Container::getInstance()->instance('lang', $lang);
    }

    public static function labels(?EnumLabeler $labeler = null): EnumLabeler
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

        return new EnumI18n($lang, dirname(__DIR__) . '/lang');
    }

    public static function formatCode(BackedEnum|int $code, string $policy = 'strict'): Code
    {
        return Code::parse($code, CodePolicy::from($policy));
    }

    /** @param array<string, mixed> $payload */
    public static function jsonResponse(array $payload = [], int $code = 200): JsonResponse
    {
        return new JsonResponse(new Cookie(new Request()), $payload, $code);
    }

    public static function htmlResponse(string $template = '', int $code = 200): ViewResponse
    {
        $app  = new App(sys_get_temp_dir());
        $view = new TemplateView($app, ['view_path' => dirname(__DIR__, 2) . '/resources' . DIRECTORY_SEPARATOR]);

        return new ViewResponse(new Cookie(new Request()), $view, $template, $code);
    }

    /** @param array<string, mixed> $config */
    public static function formatter(array $config = [], ?EnumLabeler $labeler = null): Formatter
    {
        $responseConfig = ResponseConfig::fromArray($config);
        $labels         = self::labels($labeler);
        $context        = new ResponseContext();
        $normalizer     = new DataNormalizer($labels, $responseConfig, $context);
        $messages       = new MessageResolver($responseConfig, $labels, $context);
        $pagination     = new PaginationFormatter($normalizer);

        return new Formatter($messages, $normalizer, $pagination);
    }

    /** @param array<string, mixed> $config */
    public static function response(array $config = [], ?EnumLabeler $labeler = null): Response
    {
        $responseConfig = ResponseConfig::fromArray($config);
        $labels         = self::labels($labeler);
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

    /** @param array<string, mixed> $config */
    public static function app(array $config = []): App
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

    public static function stubLabeler(?string $label = null): EnumLabeler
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

    /** @param array<class-string, array<string, string>> $map */
    public static function labelerFor(array $map): EnumLabeler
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

    /** 模拟严格缺文案模式：读取文案时直接抛出异常。 */
    public static function throwingLabeler(): EnumLabeler
    {
        return new class () implements EnumLabeler {
            public function tryLabel(BackedEnum $case, string $group = 'enums'): ?string
            {
                throw new RuntimeException('Missing label for ' . $case::class . '::' . $case->name);
            }
        };
    }

    public static function tempRoot(string $prefix, string $subdir = ''): string
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'think-response-tool-tests';
        if (!is_dir($base) && !mkdir($base, 0777, true) && !is_dir($base)) {
            throw new RuntimeException(sprintf('无法创建工具自测根目录：%s', $base));
        }

        $root   = $base . DIRECTORY_SEPARATOR . $prefix . '-' . bin2hex(random_bytes(6));
        $target = $subdir === '' ? $root : $root . DIRECTORY_SEPARATOR . $subdir;
        if (!mkdir($target, 0777, true) && !is_dir($target)) {
            throw new RuntimeException(sprintf('无法创建工具自测目录：%s', $target));
        }

        return $root;
    }

    public static function writeTempFile(string $path, string $content): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException(sprintf('无法创建工具自测文件目录：%s', $dir));
        }

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException(sprintf('无法写入工具自测文件：%s', $path));
        }
    }

    public static function removeTempRoot(string $root): void
    {
        if (!is_dir($root)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if (!$item instanceof SplFileInfo) {
                continue;
            }

            if ($item->isDir()) {
                rmdir($item->getPathname());

                continue;
            }

            unlink($item->getPathname());
        }

        rmdir($root);
    }
}
