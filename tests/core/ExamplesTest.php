<?php

declare(strict_types=1);

namespace tests\core;

use app\controller\UserController;
use app\enum\BizCode;
use app\exception\BusinessException;
use app\support\CustomFormatter;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\support\EnumLabelerAdapter;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use RuntimeException;
use SplFileInfo;
use tests\TestCase;
use think\App;
use think\Container;
use think\Lang;
use think\Request;
use think\Response as ThinkResponse;

/**
 * examples/ 目录的可复制示例烟测。
 *
 * 示例不参与 Composer 自动加载：测试先 require_once 示例文件，再使用其中的类。
 */
final class ExamplesTest extends TestCase
{
    /**
     * 可直接加载并执行的示例文件。
     */
    private const EXECUTABLE = [
        'BizCode.php',
        'exception/BusinessException.php',
        'support/CustomFormatter.php',
        'controller/UserController.php',
        'config/think_response.php',
    ];

    /**
     * 语言包示例：相对路径 => 期望文案。
     *
     * @var array<string, string>
     */
    private const LANGUAGE_FIXTURES = [
        'lang/zh-cn/enums.php' => '登录成功',
        'lang/en/enums.php' => 'Login successful',
    ];

    /**
     * 依赖完整 HTTP 与路由上下文的示例，只做语法与存在性检查。
     *
     * @var array<string, string>
     */
    private const SKIPPED_EXECUTION = [
        'route/app.php' => '依赖路由注册上下文',
    ];

    public function testAllExamplePhpFilesHaveValidSyntax(): void
    {
        foreach (self::exampleFiles() as $file) {
            $output = [];
            $status = 0;
            exec(sprintf('%s -l %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg($file)), $output, $status);

            self::assertSame(0, $status, implode("\n", $output));
        }
    }

    public function testExampleClassificationCoversEveryPhpFile(): void
    {
        $root = self::examplesRoot() . DIRECTORY_SEPARATOR;
        $actual = [];

        foreach (self::exampleFiles() as $file) {
            $actual[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root)));
        }

        $classified = [];
        foreach (self::EXECUTABLE as $relative) {
            $classified[$relative] = 'executable';
        }
        foreach (self::LANGUAGE_FIXTURES as $relative => $_) {
            $classified[$relative] = 'language';
        }
        foreach (self::SKIPPED_EXECUTION as $relative => $_) {
            $classified[$relative] = 'skipped';
        }

        self::assertCount(count($classified), array_unique(array_keys($classified)), '示例分类中存在重复文件');

        sort($actual, SORT_STRING);
        ksort($classified, SORT_STRING);
        self::assertSame(array_keys($classified), $actual, '示例 PHP 文件必须全部显式归类');
    }

    public function testSkippedExamplesExistAndHaveReasons(): void
    {
        $root = self::examplesRoot();

        foreach (self::SKIPPED_EXECUTION as $relative => $reason) {
            self::assertFileExists($root . DIRECTORY_SEPARATOR . $relative);
            self::assertNotSame('', trim($reason), $relative . ' 缺少跳过理由');
        }
    }

    public function testExampleEnumDeclaresBusinessCodes(): void
    {
        self::loadExample('BizCode.php');

        self::assertTrue(enum_exists(BizCode::class));
        self::assertSame(200101, BizCode::LOGIN_SUCCESS->value);
        self::assertSame(401005, BizCode::INVALID_TOKEN->value);
        self::assertSame('登录成功', BizCode::defaultMessages()['LOGIN_SUCCESS']);
    }

    public function testExampleExceptionCarriesBusinessCode(): void
    {
        self::loadExample('exception/BusinessException.php');

        self::assertTrue(class_exists(BusinessException::class));

        $exception = new BusinessException(401005, '登录已过期');

        self::assertSame(401005, $exception->responseCode());
        self::assertSame('登录已过期', $exception->responseMessage());
        self::assertSame('业务处理失败', (new BusinessException(401005))->responseMessage());
    }

    public function testExampleConfigIsAcceptedByResponseConfig(): void
    {
        self::loadExample('BizCode.php');
        $config = self::loadDataFile('config/think_response.php');

        self::assertSame([BizCode::class], $config['enum']);
        self::assertSame('strict', $config['code_policy']);

        $parsed = ResponseConfig::fromArray($config);

        self::assertSame([BizCode::class], $parsed->enums);
        self::assertFalse($parsed->exception->enable);
    }

    public function testExampleLanguagePacksDeclareExpectedMessages(): void
    {
        foreach (self::LANGUAGE_FIXTURES as $relative => $expected) {
            $messages = self::loadDataFile($relative);

            /** @var array<string, string> $cases */
            $cases = $messages[BizCode::class] ?? [];
            self::assertSame($expected, $cases['LOGIN_SUCCESS'] ?? null, $relative);
        }
    }

    public function testExampleLanguagePacksDriveResponseMessages(): void
    {
        self::loadExample('BizCode.php');

        self::assertSame('登录成功', self::exampleLabeler('zh-cn')->label(BizCode::LOGIN_SUCCESS));
        self::assertSame('Login successful', self::exampleLabeler('en')->label(BizCode::LOGIN_SUCCESS));
    }

    public function testExampleControllerBuildsResponses(): void
    {
        self::loadExample('BizCode.php');
        self::loadExample('controller/UserController.php');

        $controller = new UserController(
            api_response(['enum' => [BizCode::class]], self::exampleLabeler('zh-cn'))
        );

        $success = self::payload($controller->index());
        self::assertSame('success', $success['status']);
        self::assertSame(200101, $success['code']);
        self::assertSame('登录成功', $success['message']);
        self::assertSame(['id' => 1, 'name' => 'Alice'], $success['data']);

        $error = self::payload($controller->show());
        self::assertSame('error', $error['status']);
        self::assertSame(401005, $error['code']);
        self::assertSame('登录已过期', $error['message']);
        self::assertSame(['token' => ['登录状态已失效']], $error['error']);

        self::assertStringContainsString('系统升级中', $controller->html()->getContent());
    }

    public function testExampleCustomFormatterKeepsFiveFieldShape(): void
    {
        self::loadExample('support/CustomFormatter.php');

        // 框架的全局助手由 App 初始化时载入，示例里的 request() 依赖它。
        require_once dirname(__DIR__, 2) . '/vendor/topthink/framework/src/helper.php';

        Container::getInstance()->instance('request', new Request());

        $formatter = new CustomFormatter();
        $payload = $formatter->format(Code::parse(200101), '获取成功', ['id' => 1], null);

        self::assertSame(['status', 'code', 'message', 'data', 'error', 'request_id'], array_keys($payload));
        self::assertSame('success', $payload['status']);
        self::assertSame(200101, $payload['code']);
        self::assertSame('获取成功', $payload['message']);
        self::assertSame(['id' => 1], $payload['data']);
    }

    /**
     * @return array<string, mixed>
     */
    private static function payload(ThinkResponse $response): array
    {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        return $payload;
    }

    private static function exampleLabeler(string $langSet): EnumLabeler
    {
        $lang = new Lang(new App(sys_get_temp_dir()));
        $lang->setLangSet($langSet);

        return new EnumLabelerAdapter(new EnumI18n($lang, self::examplesRoot() . DIRECTORY_SEPARATOR . 'lang'));
    }

    /**
     * 载入声明类或常量的示例文件。
     */
    private static function loadExample(string $relative): void
    {
        $path = self::examplePath($relative);

        if (!is_file($path)) {
            throw new RuntimeException('示例文件不存在：' . $relative);
        }

        require_once $path;
    }

    /**
     * 载入返回配置或语言包数组的示例文件。
     *
     * @return array<array-key, mixed>
     */
    private static function loadDataFile(string $relative): array
    {
        $path = self::examplePath($relative);

        if (!is_file($path)) {
            throw new RuntimeException('示例文件不存在：' . $relative);
        }

        /** @var array<array-key, mixed> $data */
        $data = require $path;

        return $data;
    }

    private static function examplePath(string $relative): string
    {
        return self::examplesRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    private static function examplesRoot(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'examples';
    }

    /**
     * @return list<string>
     */
    private static function exampleFiles(): array
    {
        $root = self::examplesRoot() . DIRECTORY_SEPARATOR;
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo) {
                continue;
            }

            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files, SORT_STRING);

        return $files;
    }
}
