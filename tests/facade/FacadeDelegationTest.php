<?php

declare(strict_types=1);

namespace tests\facade;

use BackedEnum;
use Initearth\ThinkResponse\facade\Response as ResponseFacade;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use think\Container;

final class FacadeDelegationTest extends TestCase
{
    public function testFacadeDelegatesToContainerBoundResponseService(): void
    {
        Container::setInstance(new Container());

        $service = new class () {
            /** @var array<int, array<int, mixed>> */
            public array $calls = [];

            /**
             * @param array<array-key, mixed>|object|bool|int|float|string|null $data
             * @param array<string, mixed> $headers
             * @param array<string, mixed> $options
             */
            public function success(
                array|object|bool|int|float|string|null $data = null,
                string $message = '',
                BackedEnum|int $code = 200,
                array $headers = [],
                array $options = []
            ): JsonResponse {
                $this->calls[] = ['success', $data, $message, $code, $headers, $options];

                return jsonResponse();
            }

            /**
             * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
             * @param array<string, mixed> $headers
             * @param array<string, mixed> $options
             */
            public function fail(
                string $message = '',
                BackedEnum|int $code = 500,
                array|object|bool|int|float|string|null $errors = null,
                array $headers = [],
                array $options = []
            ): JsonResponse {
                $this->calls[] = ['fail', $message, $code, $errors, $headers, $options];

                return jsonResponse();
            }
        };

        Container::getInstance()->instance(Response::class, $service);

        ResponseFacade::success(['id' => 1], 'created', 201);

        self::assertSame([[
            'success',
            ['id' => 1],
            'created',
            201,
            [],
            [],
        ]], $service->calls);
    }
}
