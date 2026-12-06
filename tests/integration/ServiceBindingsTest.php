<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkResponse\contract\ArrayFormatter;
use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\support\Formatter as FormatterImplementation;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\ResponseConfig;
use RuntimeException;
use stdClass;
use tests\TestCase;
use think\exception\Handle as ThinkHandle;

final class ServiceBindingsTest extends TestCase
{
    public function testServiceRegistersTypedConfigAndDeclarativeContainerBindings(): void
    {
        $app = create_test_app();

        (new Service($app))->register();

        $config = $app->make(ResponseConfig::class);
        if (!$config instanceof ResponseConfig) {
            throw new RuntimeException('ResponseConfig binding is missing.');
        }

        self::assertInstanceOf(ResponseConfig::class, $config);
        self::assertSame(FormatterImplementation::class, $app->getAlias(Formatter::class));
        self::assertSame(FormatterImplementation::class, $app->getAlias(ArrayFormatter::class));
        self::assertSame(Response::class, $app->getAlias(Response::class));
        self::assertInstanceOf(ResponseFactory::class, $app->make(ResponseFactory::class));
    }

    public function testServiceRegistersResponseFactoryAsSharedInstance(): void
    {
        $app = create_test_app();

        (new Service($app))->register();

        $factory = $app->make(ResponseFactory::class);

        self::assertInstanceOf(ResponseFactory::class, $factory);
        self::assertSame($factory, $app->make(ResponseFactory::class));
    }

    public function testServiceReplacesCustomExceptionHandlerOnReplacePolicy(): void
    {
        $app = create_test_app(['exception' => ['enable' => true, 'handler' => 'replace']]);
        $app->bind(ThinkHandle::class, stdClass::class);

        (new Service($app))->register();

        self::assertSame(Handle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testServiceKeepsCustomExceptionHandlerOnAutoPolicy(): void
    {
        $app = create_test_app(['exception' => ['enable' => true]]);
        $app->bind(ThinkHandle::class, stdClass::class);

        (new Service($app))->register();

        self::assertSame(stdClass::class, $app->getAlias(ThinkHandle::class));
    }

    public function testServiceSkipsCustomExceptionHandlerOnSkipPolicy(): void
    {
        $app = create_test_app(['exception' => ['enable' => true, 'handler' => 'skip']]);
        $app->bind(ThinkHandle::class, stdClass::class);

        (new Service($app))->register();

        self::assertSame(stdClass::class, $app->getAlias(ThinkHandle::class));
    }
}
