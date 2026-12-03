<?php

declare(strict_types=1);

namespace tests\support;

use Initearth\ThinkEnums\EnhancedEnum;
use Initearth\ThinkEnums\EnumEnhance;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\support\Formatter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use think\Paginator;

final class FormatterTest extends TestCase
{
    /** @return array<string, mixed> */
    private function defaultConfig(): array
    {
        $config = require __DIR__ . '/../../src/config/think_response.php';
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

    public function testFormatSuccess(): void
    {
        $formatter = formatter($this->defaultConfig());

        $result = $formatter->format(['id' => 1], '', 200101);

        self::assertSame('success', $result['status']);
        self::assertSame(200101, $result['code']);
        self::assertSame('操作成功', $result['message']);
        self::assertSame(['id' => 1], $result['data']);
        self::assertEquals((object) [], $result['error']);
    }

    public function testFormatFail(): void
    {
        $formatter = formatter($this->defaultConfig());

        $result = $formatter->format(null, '参数错误', 404001, ['email' => ['邮箱不能为空']]);

        self::assertSame('error', $result['status']);
        self::assertSame(404001, $result['code']);
        self::assertSame('参数错误', $result['message']);
        self::assertEquals((object) [], $result['data']);
        self::assertSame(['email' => ['邮箱不能为空']], $result['error']);
    }

    public function testSchemaIsFixed(): void
    {
        $result = formatter()->format(['id' => 1], 'ok', 200, ['detail' => 'x']);

        self::assertSame(['status', 'code', 'message', 'data', 'error'], array_keys($result));
    }

    public function testExplicitMessageTakesPriority(): void
    {
        $formatter = formatter([
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $formatter->format(null, '显式消息', 200101);

        self::assertSame('显式消息', $result['message']);
    }

    public function testLangMessageTakesPriorityOverConfig(): void
    {
        $formatter = formatter([
            'enum'            => FormatterTestCode::class,
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ], labelerFor([FormatterTestCode::class => ['LoginSuccess' => '语言包消息']]));

        $result = $formatter->format(null, '', 200101);

        self::assertSame('语言包消息', $result['message']);
    }

    public function testLabelerMessageIsUsed(): void
    {
        $formatter = formatter(
            ['enum' => FormatterTestCode::class],
            labelerFor([FormatterTestCode::class => ['LoginSuccess' => '按需加载消息']])
        );
        $result = $formatter->format(null, '', 200101);

        self::assertSame('按需加载消息', $result['message']);
    }

    public function testConfigMessageTakesPriorityOverStatus(): void
    {
        $formatter = formatter([
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $formatter->format(null, '', 200101);

        self::assertSame('配置消息', $result['message']);
    }

    public function testDefaultMessageFallback(): void
    {
        $formatter = formatter([
            'messages'        => [],
            'default_message' => ['success' => '成功兜底', 'error' => '异常兜底', 'fail' => '失败兜底'],
        ]);

        self::assertSame('成功兜底', $formatter->format(null, '', 206001)['message']);
        self::assertSame('异常兜底', $formatter->format(null, '', 406001)['message']);
    }

    public function testEmptyDataBecomesObject(): void
    {
        $formatter = formatter();

        self::assertEquals((object) [], $formatter->format([], '', 200)['data']);
        self::assertEquals((object) [], $formatter->format(null, '', 200)['data']);
    }

    public function testPaginate(): void
    {
        $paginator = self::createStub(Paginator::class);
        $paginator->method('items')->willReturn([['id' => 1]]);
        $paginator->method('count')->willReturn(1);
        $paginator->method('listRows')->willReturn(10);
        $paginator->method('currentPage')->willReturn(2);
        $paginator->method('lastPage')->willReturn(3);
        $paginator->method('total')->willReturn(21);
        $paginator->method('hasMore')->willReturn(true);

        $formatter = formatter($this->defaultConfig());
        $result = $formatter->format($paginator, '', 200);

        /** @var array<string, mixed> $data */
        $data = $result['data'];
        /** @var array<string, mixed> $meta */
        $meta = $data['meta'];
        /** @var array<string, mixed> $pagination */
        $pagination = $meta['pagination'];

        self::assertSame([['id' => 1]], $data['data']);
        self::assertSame(1, $pagination['count']);
        self::assertSame(10, $pagination['per_page']);
        self::assertSame(2, $pagination['current_page']);
        self::assertSame(3, $pagination['last_page']);
        self::assertSame(21, $pagination['total']);
        self::assertSame(3, $pagination['total_pages']);
        self::assertTrue($pagination['has_more']);
        self::assertArrayHasKey('links', $pagination);
    }

    public function testNoContentHasEmptyBody(): void
    {
        $response = (formatter())->success([], '', 204);

        self::assertSame(204, $response->getCode());
        self::assertSame('', $response->getContent());
    }

    public function testStringErrorIsNormalized(): void
    {
        $result = (formatter())->format(null, '', 500, 'boom');

        self::assertSame(['message' => 'boom'], $result['error']);
    }

    public function testInvalidCodeFallsBackTo500(): void
    {
        $result = (formatter())->format(null, '', 999999);

        self::assertSame(500, $result['code']);
        self::assertSame('fail', $result['status']);
    }

    public function testStrictCodeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (formatter(['strict_code' => true]))->format(null, '', 999999);
    }

    public function testEnumBasedMessage(): void
    {
        $formatter = formatter(
            ['enum' => FormatterTestCode::class],
            labelerFor([FormatterTestCode::class => ['LoginSuccess' => '枚举消息']])
        );
        $result = $formatter->format(null, '', FormatterTestCode::LoginSuccess);

        self::assertSame('枚举消息', $result['message']);
        self::assertSame(200101, $result['code']);
    }

    public function testFindsMessageFromSecondEnum(): void
    {
        $formatter = formatter(
            ['enum' => [FormatterTestCode::class, SecondaryFormatterTestCode::class]],
            labelerFor([SecondaryFormatterTestCode::class => ['TokenNeedsRefresh' => '令牌需要刷新']])
        );

        self::assertSame('令牌需要刷新', $formatter->format(null, '', 401006)['message']);
    }

    public function testFirstEnumWinsWhenCodeDuplicated(): void
    {
        $formatter = formatter(
            ['enum' => [FormatterTestCode::class, SecondaryFormatterTestCode::class]],
            labelerFor([
                FormatterTestCode::class         => ['LoginSuccess' => '主枚举'],
                SecondaryFormatterTestCode::class => ['LoginSuccess' => '次枚举'],
            ])
        );

        self::assertSame('主枚举', $formatter->format(null, '', 200101)['message']);
    }

    public function testInvalidEnumConfigThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        formatter(['enum' => [\stdClass::class]]);
    }

    public function testModernEnumLangKey(): void
    {
        $formatter = formatter(
            ['enum' => FormatterTestCode::class],
            labelerFor([FormatterTestCode::class => ['LoginSuccess' => '新式语言包消息']])
        );

        self::assertSame('新式语言包消息', $formatter->format(null, '', 200101)['message']);
    }

    public function testEnumSelfProvidedMessageFallback(): void
    {
        $formatter = formatter(['enum' => SelfDescribingCode::class]);
        self::assertSame('令牌已过期', $formatter->format(null, '', 401007)['message']);

        $configured = formatter([
            'enum'     => SelfDescribingCode::class,
            'messages' => [401007 => '配置消息'],
        ]);
        self::assertSame('配置消息', $configured->format(null, '', 401007)['message']);

        $withLabeler = formatter(
            ['enum' => SelfDescribingCode::class],
            labelerFor([SelfDescribingCode::class => ['Expired' => '语言包消息']])
        );
        self::assertSame('语言包消息', $withLabeler->format(null, '', 401007)['message']);
    }

    public function testDifferentLabelerCanReplaceMessage(): void
    {
        $formatter = formatter(['enum' => FormatterTestCode::class]);
        self::assertSame('操作成功', $formatter->format(null, '', 200101)['message']);

        $replaced = formatter(
            ['enum' => FormatterTestCode::class],
            labelerFor([FormatterTestCode::class => ['LoginSuccess' => '替换消息']])
        );
        self::assertSame('替换消息', $replaced->format(null, '', 200101)['message']);
    }

    public function testFailWithSuccessCodeNormalizes(): void
    {
        $response = (formatter())->fail('失败消息', 200);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame(500, $payload['code']);
        self::assertSame('fail', $payload['status']);
    }

    public function testErrorWithSuccessCodeNormalizes(): void
    {
        $response = (formatter())->error('请求失败', 200);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame(400, $payload['code']);
        self::assertSame('error', $payload['status']);
    }

    public function testSuccessWithFailureCodeNormalizes(): void
    {
        $response = (formatter())->success(['id' => 1], '', 500);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame(200, $payload['code']);
        self::assertSame('success', $payload['status']);
    }

    public function testStrictCodeRejectsIntentMismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fail() requires a 5xx response code, got 200.');

        (formatter(['strict_code' => true]))->fail('失败消息', 200);
    }

    public function testStrictCodeRejectsWrongFailureSegment(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error() requires a 4xx response code, got 500.');

        (formatter(['strict_code' => true]))->error('请求失败', 500);
    }
}

enum SelfDescribingCode: int implements DescribedEnum
{
    case Expired = 401007;

    public function responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        return self::messages()[$this->value] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public static function messages(): array
    {
        return [401007 => '令牌已过期'];
    }
}

enum FormatterTestCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LoginSuccess = 200101;
}

enum SecondaryFormatterTestCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LoginSuccess = 200101;
    case TokenNeedsRefresh = 401006;
}
