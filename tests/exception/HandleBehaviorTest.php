<?php

declare(strict_types=1);

namespace tests\exception;

use BackedEnum;
use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\value\ResponseConfig;
use PHPUnit\Framework\TestCase;
use think\exception\ValidateException;
use think\Request;

final class HandleBehaviorTest extends TestCase
{
    public function testHandleMapsValidationErrorsIntoUnifiedFailPayload(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => ['always' => true, 'debug' => false],
        ]);

        $formatter = new class () implements Formatter {
            /** @var array<int, mixed> */
            public array $arguments = [];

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
                $this->arguments = [$message, $code, $data, $headers, $options];

                return jsonResponse();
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
                $this->arguments = [$message, $code, $errors, $headers, $options];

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
                $this->arguments = [$message, $code, $errors, $headers, $options];

                return jsonResponse();
            }
        };

        $errors = ['email' => ['邮箱不能为空']];

        (new Handle(testApp(), $config, $formatter))->render(
            new Request(),
            new ValidateException($errors)
        );

        self::assertIsString($formatter->arguments[0]);
        self::assertSame(422, $formatter->arguments[1]);
        self::assertSame($errors, $formatter->arguments[2]);
    }
}
