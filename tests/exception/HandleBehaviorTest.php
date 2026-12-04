<?php

declare(strict_types=1);

namespace tests\exception;

use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use PHPUnit\Framework\TestCase;
use think\exception\ValidateException;
use think\Paginator;
use think\Request;

final class HandleBehaviorTest extends TestCase
{
    public function testHandleMapsValidationErrorsIntoUnifiedFailPayload(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => ['json_mode' => 'always', 'debug' => false],
        ]);

        $spy = new class () implements Formatter {
            /** @var array<int, mixed> */
            public array $arguments = [];

            public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array
            {
                $this->arguments = [$message, $code->value, $errors];

                return [
                    'status'  => $code->status->value,
                    'code'    => $code->value,
                    'message' => $message,
                    'data'    => $data,
                    'error'   => $errors,
                ];
            }

            /** @param Paginator<mixed> $paginator */
            public function paginate(Paginator $paginator): array
            {
                return [];
            }
        };

        $app = create_test_app();
        $app->instance(\think\Cookie::class, new \think\Cookie(new Request(), []));
        $response = new Response($spy, new ResponseFactory($app, $config), $config);
        $errors = ['email' => ['邮箱不能为空']];

        (new Handle($app, $config, $response))->render(
            new Request(),
            new ValidateException($errors)
        );

        self::assertIsString($spy->arguments[0]);
        self::assertSame(422, $spy->arguments[1]);
        self::assertSame($errors, $spy->arguments[2]);
    }
}
