<?php

declare(strict_types=1);

namespace tests;

use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

final class ArchitectureTest extends TestCase
{
    public function testFormatterHasSingleResponseEntryPoint(): void
    {
        $methods = array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            (new ReflectionClass(Formatter::class))->getMethods()
        );
        sort($methods);

        self::assertSame(['format', 'paginate'], $methods);
    }

    public function testResponseExposesFiveEntryMethods(): void
    {
        $methods = array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            (new ReflectionClass(Response::class))->getMethods(ReflectionMethod::IS_PUBLIC)
        );
        sort($methods);

        self::assertSame(['__construct', 'error', 'fail', 'html', 'redirect', 'success'], $methods);
    }

    public function testExceptionHandlerDelegatesToResponse(): void
    {
        $constructor = (new ReflectionClass(Handle::class))->getConstructor();
        self::assertNotNull($constructor);

        $names = array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->getName(),
            $constructor->getParameters()
        );

        self::assertContains('response', $names);
        self::assertNotContains('formatter', $names);
    }
}
