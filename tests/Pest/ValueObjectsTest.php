<?php

declare(strict_types=1);

use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ResponseConfig;

test('code derives HTTP status from business code', function (): void {
    expect(Code::from(200101)->httpStatus)->toBe(200)
        ->and(Code::from(404001)->httpStatus)->toBe(404)
        ->and(Code::from(500102)->httpStatus)->toBe(500);
});

test('http status policy only rewrites failure responses', function (): void {
    expect(Code::from(200101)->httpStatusFor(HttpStatusPolicy::Always200))->toBe(200)
        ->and(Code::from(404001)->httpStatusFor(HttpStatusPolicy::Always200))->toBe(200)
        ->and(Code::from(404001)->httpStatusFor(HttpStatusPolicy::Always500))->toBe(500);
});

test('response config exposes messages and defaults through property hooks', function (): void {
    $config = ResponseConfig::fromArray([
        'messages'        => [200101 => '登录成功'],
        'default_message' => ['success' => '默认成功'],
    ]);

    expect($config->messages[200101])->toBe('登录成功')
        ->and($config->defaultMessages['success'])->toBe('默认成功')
        ->and($config->locale)->toBe('enums');
});
