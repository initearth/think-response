<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Exception;

use Initearth\ThinkResponse\Contracts\ResponsiveException;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Request;
use think\Response as ThinkResponse;

final class TestResponsiveException extends \RuntimeException implements ResponsiveException
{
    public function __construct()
    {
        parent::__construct('raw jwt error', 401002);
    }

    public function responseCode(): int
    {
        return 401002;
    }

    public function responseMessage(): string
    {
        return '签名无效';
    }
}

final class HandleTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(new Container());
        Container::getInstance()->instance('lang', new \stdClass());
    }

    public function testValidateExceptionIsReturnedAsJson(): void
    {
        [$app, $spy] = $this->appWithResponseSpy(['always' => true]);
        $errors = ['email' => ['邮箱不能为空']];

        $response = (new Handle($app))->render(new Request(), new ValidateException($errors));

        self::assertSame('fail', $response->getContent());
        self::assertSame(422, $spy->arguments[1]);
        self::assertSame($errors, $spy->arguments[2]);
    }

    public function testAcceptJsonSelectsJsonResponse(): void
    {
        [$app, $spy] = $this->appWithResponseSpy();
        $request = (new Request())->withHeader(['Accept' => 'application/json']);

        $response = (new Handle($app))->render($request, new \RuntimeException('boom'));

        self::assertSame('fail', $response->getContent());
        self::assertSame(500, $spy->arguments[1]);
    }

    public function testResponsiveExceptionUsesItsResponseCode(): void
    {
        [$app, $spy] = $this->appWithResponseSpy(['always' => true]);

        $response = (new Handle($app))->render(new Request(), new TestResponsiveException());

        self::assertSame('签名无效', $spy->arguments[0]);
        self::assertSame(401002, $spy->arguments[1]);
        self::assertNull($spy->arguments[2]);
        self::assertSame('fail', $response->getContent());
    }

    public function testHttpResponseExceptionIsPassedThrough(): void
    {
        [$app] = $this->appWithResponseSpy();
        $expected = ThinkResponse::create('jump');

        $response = (new Handle($app))->render(
            new Request(),
            new HttpResponseException($expected)
        );

        self::assertSame($expected, $response);
    }

    /**
     * @return array{0: App, 1: object}
     */
    private function appWithResponseSpy(array $exceptionConfig = []): array
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['response' => ['exception' => $exceptionConfig]]);

        $spy = new class () {
            public array $arguments = [];

            public function fail(string $message = '', int $code = 500, mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
            {
                $this->arguments = [$message, $code, $errors, $headers, $options];

                return ThinkResponse::create('fail');
            }
        };

        $app->instance(Response::class, $spy);

        return [$app, $spy];
    }
}
