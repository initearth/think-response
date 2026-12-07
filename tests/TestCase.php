<?php

declare(strict_types=1);

namespace tests;

use BackedEnum;
use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\value\Code;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use tests\Support\TestHarness;
use think\App;
use think\response\View as ViewResponse;

/**
 * 全部测试的公共基类，提供统一的夹具装配入口。
 */
abstract class TestCase extends PHPUnitTestCase
{
    /** 项目根目录绝对路径。 */
    protected function root(): string
    {
        return dirname(__DIR__);
    }

    protected function resetContainer(): void
    {
        TestHarness::resetContainer();
    }

    protected function labels(?EnumLabeler $labeler = null): EnumLabeler
    {
        return TestHarness::labels($labeler);
    }

    protected function formatCode(BackedEnum|int $code, string $policy = 'strict'): Code
    {
        return TestHarness::formatCode($code, $policy);
    }

    /** @param array<string, mixed> $payload */
    protected function jsonResponse(array $payload = [], int $code = 200): JsonResponse
    {
        return TestHarness::jsonResponse($payload, $code);
    }

    protected function htmlResponse(string $template = '', int $code = 200): ViewResponse
    {
        return TestHarness::htmlResponse($template, $code);
    }

    /** @param array<string, mixed> $config */
    protected function formatter(array $config = [], ?EnumLabeler $labeler = null): Formatter
    {
        return TestHarness::formatter($config, $labeler);
    }

    /** @param array<string, mixed> $config */
    protected function response(array $config = [], ?EnumLabeler $labeler = null): Response
    {
        return TestHarness::response($config, $labeler);
    }

    /** @param array<string, mixed> $config */
    protected function harnessApp(array $config = []): App
    {
        return TestHarness::app($config);
    }

    protected function stubLabeler(?string $label = null): EnumLabeler
    {
        return TestHarness::stubLabeler($label);
    }

    /** @param array<class-string, array<string, string>> $map */
    protected function labelerFor(array $map): EnumLabeler
    {
        return TestHarness::labelerFor($map);
    }

    protected function throwingLabeler(): EnumLabeler
    {
        return TestHarness::throwingLabeler();
    }

    protected function tempRoot(string $prefix, string $subdir = ''): string
    {
        return TestHarness::tempRoot($prefix, $subdir);
    }

    protected function writeTempFile(string $path, string $content): void
    {
        TestHarness::writeTempFile($path, $content);
    }

    protected function removeTempRoot(string $root): void
    {
        TestHarness::removeTempRoot($root);
    }
}
