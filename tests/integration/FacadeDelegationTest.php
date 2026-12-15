<?php

declare(strict_types=1);

namespace tests\integration;

use BackedEnum;
use Initearth\ThinkResponse\facade\Response as ResponseFacade;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use tests\TestCase;
use think\Container;
use think\response\View as ViewResponse;

final class FacadeDelegationTest extends TestCase
{
    public function testFacadeDelegatesToContainerBoundResponseService(): void
    {
        Container::setInstance(new Container());

        $service = new class () {
            /** @var array<int, array<int, mixed>> */
            public array $calls = [];

            /**
             * @param array<string, mixed> $headers
             * @param array<string, mixed> $options
             */
            public function success(
                mixed $data = null,
                string $message = '',
                BackedEnum|int $code = 200,
                array $headers = [],
                array $options = []
            ): JsonResponse {
                $this->calls[] = ['success', $data, $message, $code, $headers, $options];

                return create_json_response();
            }

            /**
             * @param array<string, mixed> $headers
             * @param array<string, mixed> $options
             */
            public function fail(
                mixed $errors = null,
                string $message = '',
                BackedEnum|int $code = 500,
                array $headers = [],
                array $options = []
            ): JsonResponse {
                $this->calls[] = ['fail', $errors, $message, $code, $headers, $options];

                return create_json_response();
            }

            /**
             * @param array<string, mixed> $vars
             * @param array<string, mixed> $headers
             * @param array<string, mixed> $options
             */
            public function html(
                string $template = '',
                array $vars = [],
                BackedEnum|int $code = 200,
                array $headers = [],
                array $options = []
            ): ViewResponse {
                $this->calls[] = ['html', $template, $vars, $code, $headers, $options];

                return create_html_response();
            }

            /**
             * @param array<string, mixed> $headers
             * @param array<string, mixed> $options
             */
            public function json(
                mixed $data = null,
                BackedEnum|int $code = 200,
                array $headers = [],
                array $options = []
            ): JsonResponse {
                $this->calls[] = ['json', $data, $code, $headers, $options];

                return create_json_response();
            }
        };

        Container::getInstance()->instance(Response::class, $service);

        ResponseFacade::success(['id' => 1], 'created', 201);
        ResponseFacade::fail(['boom'], 'failed');
        ResponseFacade::json(['raw' => 1], 202, ['X-Raw' => '1']);
        ResponseFacade::html('notice', ['message' => 'delegated'], 202);

        self::assertSame(['success', ['id' => 1], 'created', 201, [], []], $service->calls[0]);
        self::assertSame(['fail', ['boom'], 'failed', 500, [], []], $service->calls[1]);
        self::assertSame(['json', ['raw' => 1], 202, ['X-Raw' => '1'], []], $service->calls[2]);
        self::assertSame(['html', 'notice', ['message' => 'delegated'], 202, [], []], $service->calls[3]);
    }
}
