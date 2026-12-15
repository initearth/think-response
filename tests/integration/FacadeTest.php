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

final class FacadeTest extends TestCase
{
    private ResponseSpy $spy;

    protected function setUp(): void
    {
        Container::setInstance(new Container());

        $this->spy = new ResponseSpy();
        Container::getInstance()->instance(Response::class, $this->spy);
    }

    protected function tearDown(): void
    {
        Container::setInstance(new Container());
        Container::getInstance()->instance('lang', new \stdClass());
    }

    public function testFacadeDelegatesToContainerBinding(): void
    {
        ResponseFacade::success([], 'via facade');
        ResponseFacade::redirect(['id' => 1], 'moved', 302, ['Location' => '/users/1']);
        ResponseFacade::error(['email' => ['required']], 'invalid', 422);
        ResponseFacade::fail(null, 'failed', 500);
        ResponseFacade::jumpSuccess('已保存', '/users/1');

        // 上一个调用会创建 App 并替换容器实例，需要重新绑定后再调用。
        Container::getInstance()->instance(Response::class, $this->spy);
        ResponseFacade::jumpError('失败', '', 0);

        self::assertSame(['success', [], 'via facade', 200, [], []], $this->spy->calls[0]);
        self::assertSame(['redirect', ['id' => 1], 'moved', 302, ['Location' => '/users/1'], []], $this->spy->calls[1]);
        self::assertSame(['error', ['email' => ['required']], 'invalid', 422, [], []], $this->spy->calls[2]);
        self::assertSame(['fail', null, 'failed', 500, [], []], $this->spy->calls[3]);
        self::assertSame(['jumpSuccess', '已保存', '/users/1', 3, [], []], $this->spy->calls[4]);
        self::assertSame(['jumpError', '失败', '', 0, [], []], $this->spy->calls[5]);
    }
}

final class ResponseSpy
{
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
    public function redirect(
        mixed $data = null,
        string $message = '',
        BackedEnum|int $code = 302,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        $this->calls[] = ['redirect', $data, $message, $code, $headers, $options];

        return create_json_response();
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function error(
        mixed $errors = null,
        string $message = '',
        BackedEnum|int $code = 400,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        $this->calls[] = ['error', $errors, $message, $code, $headers, $options];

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
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function jumpSuccess(
        string $message = '操作成功',
        ?string $url = null,
        int $wait = 3,
        array $headers = [],
        array $options = []
    ): ViewResponse {
        $this->calls[] = ['jumpSuccess', $message, $url, $wait, $headers, $options];

        return create_html_response();
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function jumpError(
        string $message = '操作失败',
        ?string $url = null,
        int $wait = 3,
        array $headers = [],
        array $options = []
    ): ViewResponse {
        $this->calls[] = ['jumpError', $message, $url, $wait, $headers, $options];

        return create_html_response();
    }
}
