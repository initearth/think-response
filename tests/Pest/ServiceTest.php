<?php

declare(strict_types=1);

use Initearth\ThinkResponse\Contracts\ArrayFormatter;
use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\Support\Formatter as FormatterImplementation;
use Initearth\ThinkResponse\Value\ResponseConfig;

test('service registers a typed config and declarative container bindings', function (): void {
    $app = pestApp(['http_status' => 'always_200']);

    (new Service($app))->register();

    $config = $app->make(ResponseConfig::class);
    if (!$config instanceof ResponseConfig) {
        throw new RuntimeException('ResponseConfig binding is missing.');
    }

    expect($config)
        ->toBeInstanceOf(ResponseConfig::class)
        ->and($config->httpStatusPolicy)
        ->toBe(HttpStatusPolicy::Always200)
        ->and($app->getAlias(Formatter::class))
        ->toBe(FormatterImplementation::class)
        ->and($app->getAlias(ArrayFormatter::class))
        ->toBe(FormatterImplementation::class)
        ->and($app->getAlias(Response::class))
        ->toBe(Response::class);
});

test('service does not replace a custom exception handler', function (): void {
    $app = pestApp();
    $app->bind(think\exception\Handle::class, stdClass::class);

    (new Service($app))->register();

    expect($app->getAlias(think\exception\Handle::class))->toBe(stdClass::class);
});
