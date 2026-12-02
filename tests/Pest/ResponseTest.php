<?php

declare(strict_types=1);

use BackedEnum;
use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Response;

test('success delegates to the injected formatter', function (): void {
    $expected = jsonResponse();

    $formatter = new class ($expected) implements Formatter {
        /** @var array<int, array<int, mixed>> */
        public array $calls = [];

        public function __construct(private readonly JsonResponse $expected)
        {
        }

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

            return $this->expected;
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

            return $this->expected;
        }
    };

    $result = (new Response($formatter))->success(
        ['id' => 1],
        'ok',
        201,
        ['X-Test' => '1'],
        ['json_encode_param' => JSON_UNESCAPED_UNICODE]
    );

    expect($result)->toBe($expected)
        ->and($formatter->calls)->toBe([[
            'success',
            ['id' => 1],
            'ok',
            201,
            ['X-Test' => '1'],
            ['json_encode_param' => JSON_UNESCAPED_UNICODE],
        ]]);
});
