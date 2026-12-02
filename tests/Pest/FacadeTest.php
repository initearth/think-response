<?php

declare(strict_types=1);

use BackedEnum;
use Initearth\ThinkResponse\Facade\Response as ResponseFacade;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Response;
use think\Container;

test('facade delegates to the container-bound response service', function (): void {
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

    expect($service->calls)->toBe([[
        'success',
        ['id' => 1],
        'created',
        201,
        [],
        [],
    ]]);
});
