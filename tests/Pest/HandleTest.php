<?php

declare(strict_types=1);

use BackedEnum;
use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Value\ResponseConfig;
use think\exception\ValidateException;
use think\Request;

test('handle maps validation errors into the unified fail payload', function (): void {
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

    (new Handle(pestApp(), $config, $formatter))->render(
        new Request(),
        new ValidateException($errors)
    );

    expect($formatter->arguments[0])->toBeString()
        ->and($formatter->arguments[1])->toBe(422)
        ->and($formatter->arguments[2])->toBe($errors);
});
