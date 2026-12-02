<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Integration;

use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Contracts\DescribedEnum;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Contracts\ResponsiveException;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Value\ResponseConfig;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\Request;

enum JwtLikeErrorCode: int implements DescribedEnum
{
    case TokenExpired = 401007;

    public function responseDescription(EnumDescriptionResolver $descriptions, string $locale = 'enums'): string
    {
        return '令牌已过期';
    }
}

final class JwtLikeException extends \RuntimeException implements ResponsiveException
{
    public function __construct()
    {
        parent::__construct('jwt library internal detail', 401007);
    }

    public function responseCode(): int
    {
        return JwtLikeErrorCode::TokenExpired->value;
    }

    public function responseMessage(): string
    {
        return '';
    }
}

final class ResponsiveExceptionIntegrationTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(new Container());
        Container::getInstance()->instance('lang', new \stdClass());
    }

    public function testJwtStyleExceptionRendersUnifiedResponse(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set([
            'response' => [
                'exception' => ['always' => true],
                'enum'      => JwtLikeErrorCode::class,
            ],
        ]);

        $rawConfig = $this->responseConfig($app);
        $config = ResponseConfig::fromArray($rawConfig);
        $formatter = formatter($rawConfig);
        $app->instance(ResponseConfig::class, $config);
        $app->instance(FormatterContract::class, $formatter);

        $response = (new Handle($app, $config, $formatter))->render(new Request(), new JwtLikeException());

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame('error', $payload['status']);
        self::assertSame(401007, $payload['code']);
        self::assertSame('令牌已过期', $payload['message']);
        self::assertStringNotContainsString('internal detail', $response->getContent());
    }

    /** @return array<string, mixed> */
    private function responseConfig(App $app): array
    {
        $config = $app->config->get('response', []);
        if (!is_array($config)) {
            return [];
        }

        $result = [];
        foreach ($config as $key => $value) {
            if (is_string($key)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
