<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkResponse\Facade\Response as ResponseFacade;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use think\Container;
use think\Response as ThinkResponse;

final class HelperAndFacadeTest extends TestCase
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

    public function testJsonSuccessHelperDelegates(): void
    {
        \json_success(['id' => 1], 'ok', 201);

        self::assertSame(['success', ['id' => 1], 'ok', 201, [], []], $this->spy->calls[0]);
    }

    public function testJsonFailHelperDelegates(): void
    {
        \json_fail('bad', 422, ['email' => 'required']);

        self::assertSame(['fail', 'bad', 422, ['email' => 'required'], [], []], $this->spy->calls[0]);
    }

    public function testFacadeDelegatesToContainerBinding(): void
    {
        ResponseFacade::success([], 'via facade');

        self::assertSame(['success', [], 'via facade', 200, [], []], $this->spy->calls[0]);
    }
}

final class ResponseSpy
{
    /** @var array<int, array<int, mixed>> */
    public array $calls = [];

    public function success(mixed $data = null, string $message = '', int $code = 200, array $headers = [], array $options = []): ThinkResponse
    {
        $this->calls[] = ['success', $data, $message, $code, $headers, $options];

        return ThinkResponse::create('ok');
    }

    public function fail(string $message = '', int $code = 500, mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        $this->calls[] = ['fail', $message, $code, $errors, $headers, $options];

        return ThinkResponse::create('fail');
    }
}
