<?php

declare(strict_types=1);

namespace tests\core;

use FilesystemIterator;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\EnumOutput;
use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use Initearth\ThinkResponse\enums\ExceptionJsonMode;
use Initearth\ThinkResponse\enums\ResponseCode;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ExceptionConfig;
use Initearth\ThinkResponse\value\ExceptionContext;
use Initearth\ThinkResponse\value\ExceptionError;
use Initearth\ThinkResponse\value\ExceptionMapping;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;
use tests\TestCase;

final class ConventionTest extends TestCase
{
    public function testSourceDirectoriesUseLowercaseAndUnderscore(): void
    {
        $directories = glob($this->root() . '/src/*', GLOB_ONLYDIR);
        foreach (is_array($directories) ? $directories : [] as $directory) {
            self::assertMatchesRegularExpression(
                '/\A[a-z][a-z0-9_]*\z/',
                basename($directory)
            );
        }

        self::assertDirectoryExists($this->root() . '/src/enums');
    }

    public function testSourceFilesFollowPsr4(): void
    {
        foreach ($this->phpFiles($this->root() . '/src') as $path) {
            $content = (string) file_get_contents($path);
            $relative = str_replace('\\', '/', substr($path, strlen($this->root() . '/src/'), -4));

            if ($relative === 'config') {
                self::assertDoesNotMatchRegularExpression('/^namespace\s+/m', $content, $path);
                continue;
            }

            self::assertSame(1, preg_match('/^namespace\s+([^;]+);/m', $content, $matches), $path);
            $namespace = $matches[1] ?? '';
            $parent = dirname($relative);
            $expected = 'Initearth\\ThinkResponse' . ($parent === '.' ? '' : '\\' . str_replace('/', '\\', $parent));
            self::assertSame($expected, $namespace, $path);
            self::assertSame(basename($relative), basename($path, '.php'), $path);
        }
    }

    public function testOldUpstreamFqcnAreGone(): void
    {
        $stale = [
            'Initearth\\ThinkEnums\\HttpStatusCode',
            'Initearth\\ThinkEnums\\EnhancedEnum',
            'Initearth\\ThinkEnums\\EnumEnhance',
            'Initearth\\ThinkEnums\\EnumI18n',
        ];

        foreach ([...$this->phpFiles($this->root() . '/src'), ...$this->phpFiles($this->root() . '/tests')] as $path) {
            $content = (string) file_get_contents($path);
            foreach ($stale as $fqcn) {
                self::assertStringNotContainsString($fqcn, $content, $path);
            }
        }
    }

    public function testTestHelperFunctionsUseSnakeCase(): void
    {
        $content = (string) file_get_contents($this->root() . '/tests/functions.php');
        self::assertGreaterThan(0, preg_match_all('/^\s*function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(/m', $content, $matches));

        foreach ($matches[1] as $name) {
            self::assertMatchesRegularExpression('/\A[a-z][a-z0-9_]*\z/', $name);
        }
    }

    public function testProductionEnumCasesUseUpperSnakeCase(): void
    {
        foreach ([ResponseStatus::class, CodePolicy::class, ResponseIntent::class, EnumOutput::class, ExceptionJsonMode::class, ExceptionHandlerPolicy::class, ResponseCode::class] as $enum) {
            foreach ((new ReflectionClass($enum))->getConstants() as $name => $_) {
                self::assertMatchesRegularExpression('/\A[A-Z][A-Z0-9_]*\z/', $name, $enum);
            }
        }
    }

    public function testValueObjectsAreReadonly(): void
    {
        $classes = [
            Code::class,
            ResponseConfig::class,
            ResponseContext::class,
            ExceptionConfig::class,
            ExceptionError::class,
            ExceptionMapping::class,
            ExceptionContext::class,
        ];

        foreach ($classes as $class) {
            self::assertTrue((new ReflectionClass($class))->isReadOnly(), $class);
        }
    }

    public function testConfigKeysUseSnakeCase(): void
    {
        /** @var array<string, mixed> $config */
        $config = require $this->root() . '/src/config.php';

        foreach (array_keys($config) as $key) {
            self::assertMatchesRegularExpression('/\A[a-z][a-z0-9_]*\z/', $key);
        }

        self::assertIsArray($config['exception']);
        foreach (array_keys($config['exception']) as $key) {
            self::assertMatchesRegularExpression('/\A[a-z][a-z0-9_]*\z/', $key);
        }
    }

    /** @return list<string> */
    private function phpFiles(string $directory): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
