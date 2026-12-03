<?php

declare(strict_types=1);

namespace tests\service;

use Initearth\ThinkResponse\contract\ArrayFormatter;
use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\support\Formatter as FormatterImplementation;
use Initearth\ThinkResponse\value\ResponseConfig;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use think\exception\Handle as ThinkHandle;

final class ServiceBindingsTest extends TestCase
{
    public function testServiceRegistersTypedConfigAndDeclarativeContainerBindings(): void
    {
        $app = testApp(['http_status' => 'always_200']);

        (new Service($app))->register();

        $config = $app->make(ResponseConfig::class);
        if (!$config instanceof ResponseConfig) {
            throw new RuntimeException('ResponseConfig binding is missing.');
        }

        self::assertInstanceOf(ResponseConfig::class, $config);
        self::assertSame(HttpStatusPolicy::Always200, $config->httpStatusPolicy);
        self::assertSame(FormatterImplementation::class, $app->getAlias(Formatter::class));
        self::assertSame(FormatterImplementation::class, $app->getAlias(ArrayFormatter::class));
        self::assertSame(Response::class, $app->getAlias(Response::class));
    }

    public function testServiceDoesNotReplaceCustomExceptionHandler(): void
    {
        $app = testApp();
        $app->bind(ThinkHandle::class, stdClass::class);

        (new Service($app))->register();

        self::assertSame(stdClass::class, $app->getAlias(ThinkHandle::class));
    }
}
