<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use FilesystemIterator;
use Initearth\ThinkResponse\Support\Formatting\DataNormalizer;
use Initearth\ThinkResponse\Support\Formatting\MessageResolver;
use Initearth\ThinkResponse\Support\Formatting\PaginationFormatter;
use Initearth\ThinkResponse\Support\Formatting\ResponseFactory;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ExceptionConfig;
use Initearth\ThinkResponse\Value\ExceptionContext;
use Initearth\ThinkResponse\Value\ExceptionMapping;
use Initearth\ThinkResponse\Value\ResponseConfig;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use RuntimeException;
use SplFileInfo;

final class ArchitectureTest extends TestCase
{
    public function testJumpSubsystemIsRemoved(): void
    {
        foreach ($this->sourceFiles() as $file) {
            self::assertStringNotContainsString('JumpRenderer', $file['content'], $file['path']);
            self::assertStringNotContainsString('JumpTemplate', $file['content'], $file['path']);
        }

        self::assertStringNotContainsString("'jump'", $this->read($this->root() . '/config/response.php'));
        self::assertFileDoesNotExist($this->root() . '/src/tpl/dispatch_jump.html');
    }

    public function testLegacyConfigurationKeysAreRemoved(): void
    {
        $config = $this->read($this->root() . '/config/response.php');

        self::assertStringNotContainsString('paginate_key', $config);
        self::assertStringNotContainsString('enumMessage', $config);
        self::assertStringNotContainsString('fromCase', $config);
    }

    public function testRawResponseCreationIsEncapsulated(): void
    {
        foreach ($this->sourceFiles() as $file) {
            if (str_ends_with($file['path'], 'JsonResponse.php')) {
                continue;
            }

            self::assertStringNotContainsString('ThinkResponse::create', $file['content'], $file['path']);
            self::assertStringNotContainsString('Response::create', $file['content'], $file['path']);
        }
    }

    public function testLegacyEnumHelpersAreRemoved(): void
    {
        foreach ($this->sourceFiles() as $file) {
            self::assertStringNotContainsString('function enumMessage(', $file['content'], $file['path']);
            self::assertStringNotContainsString('::enumMessage(', $file['content'], $file['path']);

            if (preg_match('/\benum\s+\w+\s*:/', $file['content']) !== 1) {
                continue;
            }

            self::assertStringNotContainsString('function message(', $file['content'], $file['path']);
            self::assertStringNotContainsString('function messages(', $file['content'], $file['path']);
        }
    }

    public function testImmutableValueObjectsAreReadonly(): void
    {
        foreach ([ExceptionConfig::class, Code::class, ExceptionContext::class] as $class) {
            self::assertTrue((new ReflectionClass($class))->isReadOnly(), $class);
        }

        foreach ([ResponseConfig::class, ExceptionMapping::class] as $class) {
            self::assertFalse((new ReflectionClass($class))->isReadOnly(), $class);
        }
    }

    public function testIdeFriendlyFacadeExistsWithoutStaticFactory(): void
    {
        $facade = $this->read($this->root() . '/src/Facade/Response.php');

        self::assertStringContainsString('@method static JsonResponse success(', $facade);
        self::assertStringContainsString('@method static JsonResponse fail(', $facade);
        self::assertStringContainsString('extends Facade', $facade);

        foreach ($this->sourceFiles() as $file) {
            self::assertStringNotContainsString('JsonResponse::make', $file['content'], $file['path']);
            self::assertStringNotContainsString('Container::getInstance()', $file['content'], $file['path']);
        }
    }

    public function testFormatterIsSplitIntoFocusedComponents(): void
    {
        $classes = [
            MessageResolver::class,
            DataNormalizer::class,
            PaginationFormatter::class,
            ResponseFactory::class,
        ];

        foreach ($classes as $class) {
            self::assertTrue(class_exists($class), $class);
        }
    }

    private function root(): string
    {
        return dirname(__DIR__);
    }

    private function read(string $path): string
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException(sprintf('Unable to read %s', $path));
        }

        return $content;
    }

    /**
     * @return list<array{path: string, content: string}>
     */
    private function sourceFiles(): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root() . '/src', FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            $files[] = ['path' => $path, 'content' => $this->read($path)];
        }

        return $files;
    }
}
