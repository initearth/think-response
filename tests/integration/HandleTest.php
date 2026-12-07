<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\contract\ResponsiveException;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use InvalidArgumentException;
use tests\TestCase;
use think\App;
use think\Container;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Paginator;
use think\Request;
use think\Response as ThinkResponse;

enum MappedResponseCode: int
{
    case Validation = 422001;
}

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
        [$app, $spy, $config] = $this->appWithResponseSpy(['json_mode' => 'always']);
        $errors = ['email' => ['邮箱不能为空']];

        $response = (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new ValidateException($errors));

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);
        self::assertSame('error', $payload['status']);
        self::assertSame(422, $spy->arguments[1]);
        self::assertSame($errors, $spy->arguments[2]);
    }

    public function testMappedErrorTakesPrecedenceOverValidateExceptionError(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'map'    => [
                ValidateException::class => [
                    'code'    => 422,
                    'message' => '验证失败',
                    'error'   => ['custom' => ['替换错误']],
                ],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(
            new Request(),
            new ValidateException(['email' => ['邮箱不能为空']])
        );

        self::assertSame(['custom' => ['替换错误']], $spy->arguments[2]);
    }

    public function testExplicitNullMappedErrorSuppressesValidateExceptionError(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'map'    => [
                ValidateException::class => [
                    'code'    => 422,
                    'message' => '验证失败',
                    'error'   => null,
                ],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(
            new Request(),
            new ValidateException(['email' => ['邮箱不能为空']])
        );

        self::assertNull($spy->arguments[2]);
    }

    public function testMoreSpecificInterfaceMappingWins(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'map'    => [
                BaseMappedInterface::class => [
                    'code'    => 400111,
                    'message' => '基础接口',
                ],
                ChildMappedInterface::class => [
                    'code'    => 422111,
                    'message' => '具体接口',
                ],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(
            new Request(),
            new InterfaceMappedException()
        );

        self::assertSame('具体接口', $spy->arguments[0]);
    }

    public function testMappedExceptionAcceptsBackedEnumCode(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'map'    => [
                ValidateException::class => [
                    'code'    => MappedResponseCode::Validation,
                    'message' => '枚举验证失败',
                    'expose'  => false,
                ],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(
            new Request(),
            new ValidateException(['email' => ['邮箱不能为空']])
        );

        self::assertSame(MappedResponseCode::Validation->value, $spy->arguments[1]);
        self::assertSame('枚举验证失败', $spy->arguments[0]);
    }

    public function testInvalidMappedCodeCoercesTo500(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(
            [
                'json_mode' => 'always',
                'map'    => [\LogicException::class => ['code' => 999, 'message' => '非法码']],
            ],
            ['code_policy' => 'coerce']
        );

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \LogicException('boom'));

        self::assertSame(500, $spy->arguments[1]);
    }

    public function testStrictCodeRejectsInvalidMappedCode(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(
            [
                'json_mode' => 'always',
                'map'    => [\LogicException::class => ['code' => 999]],
            ],
            ['code_policy' => 'strict']
        );

        $this->expectException(InvalidArgumentException::class);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \LogicException('boom'));
    }

    public function testStrictCodeRejectsSuccessMappedCode(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(
            [
                'json_mode' => 'always',
                'map'    => [\LogicException::class => ['code' => 200000]],
            ],
            ['code_policy' => 'strict']
        );

        $this->expectException(InvalidArgumentException::class);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \LogicException('boom'));
    }

    public function testDebugExposesMessageOnly(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'debug'     => true,
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \RuntimeException('boom'));

        self::assertSame('boom', $spy->arguments[0]);
        self::assertNull($spy->arguments[2]);
    }

    public function testDebugDisabledHidesMessage(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'debug'     => false,
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \RuntimeException('boom'));

        self::assertSame('', $spy->arguments[0]);
        self::assertNull($spy->arguments[2]);
    }

    public function testDebugNullFollowsApplicationDebug(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(['json_mode' => 'always']);
        $app->debug(true);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \RuntimeException('boom'));

        self::assertSame('boom', $spy->arguments[0]);

        [$app, $spy, $config] = $this->appWithResponseSpy(['json_mode' => 'always']);
        $app->debug(false);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \RuntimeException('boom'));

        self::assertSame('', $spy->arguments[0]);
    }

    public function testMappedErrorIsKeptInDebugMode(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'debug'     => true,
            'map'       => [
                ValidateException::class => [
                    'code'    => 422,
                    'message' => '验证失败',
                    'error'   => ['email' => ['邮箱不能为空']],
                ],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(
            new Request(),
            new ValidateException(['raw' => ['被替换']])
        );

        /** @var array<string, mixed> $errors */
        $errors = $spy->arguments[2];
        self::assertSame(['邮箱不能为空'], $errors['email']);
        self::assertArrayNotHasKey('exception', $errors);
        self::assertArrayNotHasKey('trace', $errors);
    }

    public function testHttpExceptionIsMappedWithHeaders(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(['json_mode' => 'always']);
        $exception = new \think\exception\HttpException(418, 'teapot', null, ['X-Teapot' => 'yes']);

        $response = (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), $exception);

        self::assertSame(418, $spy->arguments[1]);
        self::assertSame('yes', $response->getHeader('X-Teapot'));
    }

    public function testAcceptJsonSelectsJsonResponse(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy();
        $request = (new Request())->withHeader(['Accept' => 'application/json']);

        $response = (new Handle($app, $config, $this->responseFor($app)))->render($request, new \RuntimeException('boom'));

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);
        self::assertSame('fail', $payload['status']);
        self::assertSame(500, $spy->arguments[1]);
    }

    public function testResponsiveExceptionUsesItsResponseCode(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(['json_mode' => 'always']);

        $response = (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new TestResponsiveException());

        self::assertSame('签名无效', $spy->arguments[0]);
        self::assertSame(401002, $spy->arguments[1]);
        self::assertNull($spy->arguments[2]);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);
        self::assertSame('error', $payload['status']);
    }

    public function testHttpResponseExceptionIsPassedThrough(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy();
        $expected = ThinkResponse::create('jump');

        $response = (new Handle($app, $config, $this->responseFor($app)))->render(
            new Request(),
            new HttpResponseException($expected)
        );

        self::assertSame($expected, $response);
    }

    public function testInvalidResponsiveExceptionCodeFallsBackTo500(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy(
            ['json_mode' => 'always'],
            ['code_policy' => 'coerce']
        );

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new InvalidResponsiveException());

        self::assertSame(500, $spy->arguments[1]);
        self::assertSame('', $spy->arguments[0]);
    }

    public function testExceptionMapCanReplaceDefaults(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode'    => 'always',

            'map'       => [
                \LogicException::class => ['code' => 418, 'message' => 'teapot'],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new ValidateException(['x' => ['y']]));

        self::assertSame(500, $spy->arguments[1]);
        self::assertSame('', $spy->arguments[0]);
    }

    public function testMoreSpecificExceptionMappingWins(): void
    {
        [$app, $spy, $config] = $this->appWithResponseSpy([
            'json_mode' => 'always',
            'map'    => [
                \RuntimeException::class => ['code' => 500111, 'message' => '宽泛映射'],
                \LogicException::class   => ['code' => 400111, 'message' => '具体映射'],
            ],
        ]);

        (new Handle($app, $config, $this->responseFor($app)))->render(new Request(), new \LogicException('boom'));

        self::assertSame(400111, $spy->arguments[1]);
        self::assertSame('具体映射', $spy->arguments[0]);
    }

    private function responseFor(App $app): Response
    {
        /** @var Response $response */
        $response = $app->make(Response::class);

        return $response;
    }

    /**
     * @param array<string, mixed> $exceptionConfig
     * @param array<string, mixed> $responseConfig
     * @return array{0: App, 1: FormatterSpy, 2: ResponseConfig}
     */
    private function appWithResponseSpy(array $exceptionConfig = [], array $responseConfig = []): array
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['think_response' => ['exception' => $exceptionConfig]]);

        $responseConfig['exception'] = $exceptionConfig;
        $config = ResponseConfig::fromArray($responseConfig);
        $app->instance(ResponseConfig::class, $config);

        $spy = new FormatterSpy();
        $app->instance(FormatterContract::class, $spy);
        $app->instance(Response::class, new Response($spy, new ResponseFactory($app, $config), $config));

        return [$app, $spy, $config];
    }
}

interface BaseMappedInterface extends \Throwable
{
}

interface ChildMappedInterface extends BaseMappedInterface
{
}

class InterfaceMappedException extends \RuntimeException implements ChildMappedInterface
{
}

final class FormatterSpy implements FormatterContract
{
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
}
