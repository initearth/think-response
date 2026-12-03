<?php

declare(strict_types=1);

namespace tests\response;

use BackedEnum;
use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;

final class ResponseDelegationTest extends TestCase
{
    public function testSuccessDelegatesToInjectedFormatter(): void
    {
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
            public function error(
                string $message = '',
                BackedEnum|int $code = 400,
                array|object|bool|int|float|string|null $errors = null,
                array $headers = [],
                array $options = []
            ): JsonResponse {
                $this->calls[] = ['error', $message, $code, $errors, $headers, $options];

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

        self::assertSame($expected, $result);
        self::assertSame([[
            'success',
            ['id' => 1],
            'ok',
            201,
            ['X-Test' => '1'],
            ['json_encode_param' => JSON_UNESCAPED_UNICODE],
        ]], $formatter->calls);
    }
}
