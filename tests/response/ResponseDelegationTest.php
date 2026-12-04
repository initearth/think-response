<?php

declare(strict_types=1);

namespace tests\response;

use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Paginator;

final class ResponseDelegationTest extends TestCase
{
    public function testSuccessDelegatesToInjectedFormatter(): void
    {
        $spy = new class () implements Formatter {
            /** @var array<int, array<int, mixed>> */
            public array $calls = [];

            public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array
            {
                $this->calls[] = [$code->value, $message, $data, $errors];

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

        $config = ResponseConfig::fromArray();
        $response = new Response($spy, new ResponseFactory(new App(sys_get_temp_dir()), $config), $config);
        $result = $response->success(['id' => 1], 'ok', 201);

        self::assertSame(201, $result->getCode());
        self::assertSame([[201, 'ok', ['id' => 1], null]], $spy->calls);
    }
}
