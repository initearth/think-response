<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use BackedEnum;
use Initearth\ThinkResponse\Facade\Response as ResponseFacade;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use think\Container;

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
        ResponseFacade::fail('failed', 422, ['email' => ['required']]);

        self::assertSame(['success', [], 'via facade', 200, [], []], $this->spy->calls[0]);
        self::assertSame(['fail', 'failed', 422, ['email' => ['required']], [], []], $this->spy->calls[1]);
    }
}

final class ResponseSpy
{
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
}
