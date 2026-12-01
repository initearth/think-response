<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Exception;

use BackedEnum;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Contracts\ResponsiveException;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Http\JsonResponse;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Paginator;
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

final class InvalidResponsiveException extends \RuntimeException implements ResponsiveException
{
    public function __construct()
    {
        parent::__construct('success code', 200000);
    }

    public function responseCode(): int
    {
        return 200000;
    }

    public function responseMessage(): string
    {
        return '不应透传';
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

        self::assertSame('[]', $response->getContent());
        self::assertSame(422, $spy->arguments[1]);
        self::assertSame($errors, $spy->arguments[2]);
    }

    public function testMappedErrorTakesPrecedenceOverValidateExceptionError(): void
    {
        [$app, $spy] = $this->appWithResponseSpy([
            'always' => true,
            'map'    => [
                ValidateException::class => [
                    'code'    => 422,
                    'message' => '验证失败',
                    'error'   => ['custom' => ['替换错误']],
                ],
            ],
        ]);

        (new Handle($app))->render(
            new Request(),
            new ValidateException(['email' => ['邮箱不能为空']])
        );

        self::assertSame(['custom' => ['替换错误']], $spy->arguments[2]);
    }

    public function testDebugDetailIsAttachedWhenDebugEnabled(): void
    {
        [$app, $spy] = $this->appWithResponseSpy([
            'always'       => true,
            'debug'        => true,
            'debug_detail' => true,
        ]);
        $exception = new \RuntimeException('boom');

        (new Handle($app))->render(new Request(), $exception);

        /** @var array<string, mixed> $errors */
        $errors = $spy->arguments[2];
        self::assertSame('boom', $errors['message']);
        self::assertSame(\RuntimeException::class, $errors['exception']);
        self::assertSame($exception->getFile(), $errors['file']);
        self::assertSame($exception->getLine(), $errors['line']);

        /** @var array<int, array<string, mixed>> $trace */
        $trace = $errors['trace'];
        self::assertNotEmpty($trace);
        self::assertArrayNotHasKey('args', $trace[0]);
    }

    public function testDebugDetailIsNotExposedWhenDebugDisabled(): void
    {
        [$app, $spy] = $this->appWithResponseSpy([
            'always'       => true,
            'debug'        => false,
            'debug_detail' => true,
        ]);

        (new Handle($app))->render(new Request(), new \RuntimeException('boom'));

        self::assertNull($spy->arguments[2]);
    }

    public function testDebugDetailKeepsMappedError(): void
    {
        [$app, $spy] = $this->appWithResponseSpy([
            'always'       => true,
            'debug'        => true,
            'debug_detail' => true,
            'map'          => [
                ValidateException::class => [
                    'code'    => 422,
                    'message' => '验证失败',
                    'error'   => ['email' => ['邮箱不能为空']],
                ],
            ],
        ]);

        (new Handle($app))->render(
            new Request(),
            new ValidateException(['raw' => ['被替换']])
        );

        /** @var array<string, mixed> $errors */
        $errors = $spy->arguments[2];
        self::assertSame(['邮箱不能为空'], $errors['email']);
        self::assertSame(ValidateException::class, $errors['exception']);
    }

    public function testAcceptJsonSelectsJsonResponse(): void
    {
        [$app, $spy] = $this->appWithResponseSpy();
        $request = (new Request())->withHeader(['Accept' => 'application/json']);

        $response = (new Handle($app))->render($request, new \RuntimeException('boom'));

        self::assertSame('[]', $response->getContent());
        self::assertSame(500, $spy->arguments[1]);
    }

    public function testResponsiveExceptionUsesItsResponseCode(): void
    {
        [$app, $spy] = $this->appWithResponseSpy(['always' => true]);

        $response = (new Handle($app))->render(new Request(), new TestResponsiveException());

        self::assertSame('签名无效', $spy->arguments[0]);
        self::assertSame(401002, $spy->arguments[1]);
        self::assertNull($spy->arguments[2]);
        self::assertSame('[]', $response->getContent());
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

    public function testInvalidResponsiveExceptionCodeFallsBackTo500(): void
    {
        [$app, $spy] = $this->appWithResponseSpy(['always' => true]);

        (new Handle($app))->render(new Request(), new InvalidResponsiveException());

        self::assertSame(500, $spy->arguments[1]);
        self::assertSame('', $spy->arguments[0]);
    }

    public function testExceptionMapCanReplaceDefaults(): void
    {
        [$app, $spy] = $this->appWithResponseSpy([
            'always'    => true,
            'map_merge' => false,
            'map'       => [
                \LogicException::class => ['code' => 418, 'message' => 'teapot'],
            ],
        ]);

        (new Handle($app))->render(new Request(), new ValidateException(['x' => ['y']]));

        self::assertSame(500, $spy->arguments[1]);
        self::assertSame('', $spy->arguments[0]);
    }

    /**
     * @param array<string, mixed> $exceptionConfig
     * @return array{0: App, 1: FormatterSpy}
     */
    private function appWithResponseSpy(array $exceptionConfig = []): array
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['response' => ['exception' => $exceptionConfig]]);

        $spy = new FormatterSpy();
        $app->instance(FormatterContract::class, $spy);

        return [$app, $spy];
    }
}

final class FormatterSpy implements FormatterContract
{
    /** @var array<int, mixed> */
    public array $arguments = [];

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse
    {
        $this->arguments = [$data, $message, $code, $headers, $options];

        return JsonResponse::make([], 200);
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(string $message = '', BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = []): JsonResponse
    {
        $this->arguments = [$message, $code, $errors, $headers, $options];

        return JsonResponse::make([], 500);
    }

    /** @return array<string, mixed> */
    public function format(mixed $data = null, string $message = '', BackedEnum|int $code = 200, mixed $errors = null, bool $failed = false): array
    {
        return [];
    }

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array
    {
        return [];
    }
}
