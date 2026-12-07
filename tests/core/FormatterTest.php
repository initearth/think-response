<?php

declare(strict_types=1);

namespace tests\core;

use DomainException;
use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;
use InvalidArgumentException;
use RuntimeException;
use tests\TestCase;
use think\Paginator;

final class FormatterTest extends TestCase
{
    public function testFormatSuccess(): void
    {
        $make_formatter = make_formatter($this->defaultConfig());

        $result = $make_formatter->format(format_code(200101), '', ['id' => 1]);

        self::assertSame('success', $result['status']);
        self::assertSame(200101, $result['code']);
        self::assertSame('操作成功', $result['message']);
        self::assertSame(['id' => 1], $result['data']);
        self::assertEquals((object) [], $result['error']);
    }

    public function testFormatFail(): void
    {
        $make_formatter = make_formatter($this->defaultConfig());

        $result = $make_formatter->format(format_code(404001), '参数错误', null, ['email' => ['邮箱不能为空']]);

        self::assertSame('error', $result['status']);
        self::assertSame(404001, $result['code']);
        self::assertSame('参数错误', $result['message']);
        self::assertEquals((object) [], $result['data']);
        self::assertSame(['email' => ['邮箱不能为空']], $result['error']);
    }

    public function testSchemaIsFixed(): void
    {
        $result = make_formatter()->format(format_code(200), 'ok', ['id' => 1], ['detail' => 'x']);

        self::assertSame(['status', 'code', 'message', 'data', 'error'], array_keys($result));
    }

    public function testExplicitMessageTakesPriority(): void
    {
        $make_formatter = make_formatter([
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $make_formatter->format(format_code(200101), '显式消息', null);

        self::assertSame('显式消息', $result['message']);
    }

    public function testLangMessageTakesPriorityOverConfig(): void
    {
        $make_formatter = make_formatter([
            'enum'            => FormatterTestCode::class,
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ], labeler_for([FormatterTestCode::class => ['LoginSuccess' => '语言包消息']]));

        $result = $make_formatter->format(format_code(200101), '', null);

        self::assertSame('语言包消息', $result['message']);
    }

    public function testLabelerMessageIsUsed(): void
    {
        $make_formatter = make_formatter(
            ['enum' => FormatterTestCode::class],
            labeler_for([FormatterTestCode::class => ['LoginSuccess' => '按需加载消息']])
        );
        $result = $make_formatter->format(format_code(200101), '', null);

        self::assertSame('按需加载消息', $result['message']);
    }

    public function testConfigMessageTakesPriorityOverStatus(): void
    {
        $make_formatter = make_formatter([
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $make_formatter->format(format_code(200101), '', null);

        self::assertSame('配置消息', $result['message']);
    }

    public function testDefaultMessageFallback(): void
    {
        $make_formatter = make_formatter([
            'messages'        => [],
            'default_message' => ['success' => '成功兜底', 'error' => '异常兜底', 'fail' => '失败兜底'],
        ]);

        self::assertSame('成功兜底', $make_formatter->format(format_code(206001), '', null)['message']);
        self::assertSame('异常兜底', $make_formatter->format(format_code(406001), '', null)['message']);
    }

    public function testInformationalBusinessCodeDoesNotReturnContinueMessage(): void
    {
        $make_formatter = make_formatter([
            'default_message' => ['success' => '兜底成功'],
        ]);

        // 2xx 仍然优先使用内置 HTTP 状态描述。
        self::assertSame('操作成功', $make_formatter->format(format_code(200101), '', null)['message']);

        // 1xx 不承载业务语义，不再返回协议层的「继续」。
        $informational = $make_formatter->format(format_code(100001), '', null)['message'];
        self::assertSame('兜底成功', $informational);
        self::assertNotSame('继续', $informational);
    }

    public function testStrictLabelerFailureFallsBackToDefaultMessage(): void
    {
        $make_formatter = make_formatter(
            ['default_message' => ['success' => '兜底成功']],
            throwing_labeler()
        );

        self::assertSame('兜底成功', $make_formatter->format(format_code(206001), '', null)['message']);
    }

    public function testEmptyDataBecomesObject(): void
    {
        $make_formatter = make_formatter();

        self::assertEquals((object) [], $make_formatter->format(format_code(200), '', [])['data']);
        self::assertEquals((object) [], $make_formatter->format(format_code(200), '', null)['data']);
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
        if ($this->paginatorSupports($paginator, 'hasMore')) {
            $paginator->method('hasMore')->willReturn(true);
        }

        $make_formatter = make_formatter($this->defaultConfig());
        $result = $make_formatter->format(format_code(200), '', $paginator);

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

    public function testPaginateDerivesHasMoreWhenPaginatorCannotAnswer(): void
    {
        $paginator = self::createStub(Paginator::class);
        $paginator->method('items')->willReturn([['id' => 1]]);
        $paginator->method('count')->willReturn(1);
        $paginator->method('listRows')->willReturn(10);
        $paginator->method('currentPage')->willReturn(2);
        $paginator->method('lastPage')->willReturn(3);
        $paginator->method('total')->willReturn(21);
        if ($this->paginatorSupports($paginator, 'hasMore')) {
            $paginator->method('hasMore')->willThrowException(new RuntimeException('not supported'));
        }

        $make_formatter = make_formatter($this->defaultConfig());
        $result = $make_formatter->format(format_code(200), '', $paginator);

        /** @var array<string, mixed> $data */
        $data = $result['data'];
        /** @var array<string, mixed> $meta */
        $meta = $data['meta'];
        /** @var array<string, mixed> $pagination */
        $pagination = $meta['pagination'];

        // hasMore() 不可用时按页码推导：当前页 2 < 末页 3。
        self::assertTrue($pagination['has_more']);
    }

    public function testPaginateDegradesWhenPaginatorCannotAnswerLastPage(): void
    {
        $paginator = self::createStub(Paginator::class);
        $paginator->method('items')->willReturn([['id' => 1]]);
        $paginator->method('count')->willReturn(1);
        $paginator->method('listRows')->willReturn(10);
        $paginator->method('currentPage')->willReturn(2);
        $paginator->method('total')->willReturn(21);
        // think-orm v3 / v4 的简洁模式不提供末页，直接抛异常。
        $paginator->method('lastPage')->willThrowException(new DomainException('not support last'));
        if ($this->paginatorSupports($paginator, 'hasMore')) {
            $paginator->method('hasMore')->willReturn(false);
        }

        $make_formatter = make_formatter($this->defaultConfig());
        $result = $make_formatter->format(format_code(200), '', $paginator);

        /** @var array<string, mixed> $data */
        $data = $result['data'];
        /** @var array<string, mixed> $meta */
        $meta = $data['meta'];
        /** @var array<string, mixed> $pagination */
        $pagination = $meta['pagination'];

        // 末页不可用时降级为 null，主体数据与其它字段照常输出。
        self::assertSame([['id' => 1]], $data['data']);
        self::assertSame(2, $pagination['current_page']);
        self::assertNull($pagination['last_page']);
        self::assertNull($pagination['total_pages']);
        self::assertFalse($pagination['has_more']);
    }

    public function testNoContentHasEmptyBody(): void
    {
        foreach ([204, 205] as $status) {
            $response = (api_response())->success([], '', $status);

            self::assertSame($status, $response->getCode());
            self::assertSame('', $response->getContent());
        }
    }

    public function testRedirectReturns302WithSuccessStatus(): void
    {
        $response = (api_response())->redirect(['url' => '/users/1']);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame(302, $response->getCode());
        self::assertSame('success', $payload['status']);
        self::assertSame(302, $payload['code']);
    }

    public function testRedirectRejectsSuccessCodeByDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('redirect() requires a 3xx response code, got 200.');

        (api_response())->redirect([], '', 200);
    }

    public function testStringErrorIsNormalized(): void
    {
        $result = (make_formatter())->format(format_code(500), '', null, 'boom');

        self::assertSame(['message' => 'boom'], $result['error']);
    }

    public function testInvalidCodeThrowsByDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid response code: 999999');

        (make_formatter())->format(format_code(999999), '', null);
    }

    public function testCoercePolicyFallsBackInvalidCode(): void
    {
        $result = (make_formatter(['code_policy' => 'coerce']))->format(format_code(999999, 'coerce'), '', null);

        self::assertSame(500, $result['code']);
        self::assertSame('fail', $result['status']);
    }

    public function testStrictCodeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (make_formatter(['code_policy' => 'strict']))->format(format_code(999999), '', null);
    }

    public function testEnumBasedMessage(): void
    {
        $make_formatter = make_formatter(
            ['enum' => FormatterTestCode::class],
            labeler_for([FormatterTestCode::class => ['LoginSuccess' => '枚举消息']])
        );
        $result = $make_formatter->format(format_code(FormatterTestCode::LoginSuccess), '', null);

        self::assertSame('枚举消息', $result['message']);
        self::assertSame(200101, $result['code']);
    }

    public function testFindsMessageFromSecondEnum(): void
    {
        $make_formatter = make_formatter(
            ['enum' => [FormatterTestCode::class, SecondaryFormatterTestCode::class]],
            labeler_for([SecondaryFormatterTestCode::class => ['TokenNeedsRefresh' => '令牌需要刷新']])
        );

        self::assertSame('令牌需要刷新', $make_formatter->format(format_code(401006), '', null)['message']);
    }

    public function testFirstEnumWinsWhenCodeDuplicated(): void
    {
        $make_formatter = make_formatter(
            ['enum' => [FormatterTestCode::class, SecondaryFormatterTestCode::class]],
            labeler_for([
                FormatterTestCode::class         => ['LoginSuccess' => '主枚举'],
                SecondaryFormatterTestCode::class => ['LoginSuccess' => '次枚举'],
            ])
        );

        self::assertSame('主枚举', $make_formatter->format(format_code(200101), '', null)['message']);
    }

    public function testInvalidEnumConfigThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        make_formatter(['enum' => [\stdClass::class]]);
    }

    public function testModernEnumLangKey(): void
    {
        $make_formatter = make_formatter(
            ['enum' => FormatterTestCode::class],
            labeler_for([FormatterTestCode::class => ['LoginSuccess' => '新式语言包消息']])
        );

        self::assertSame('新式语言包消息', $make_formatter->format(format_code(200101), '', null)['message']);
    }

    public function testEnumSelfProvidedMessageFallback(): void
    {
        $make_formatter = make_formatter(['enum' => SelfDescribingCode::class]);
        self::assertSame('令牌已过期', $make_formatter->format(format_code(401007), '', null)['message']);

        $configured = make_formatter([
            'enum'     => SelfDescribingCode::class,
            'messages' => [401007 => '配置消息'],
        ]);
        self::assertSame('配置消息', $configured->format(format_code(401007), '', null)['message']);

        $withLabeler = make_formatter(
            ['enum' => SelfDescribingCode::class],
            labeler_for([SelfDescribingCode::class => ['Expired' => '语言包消息']])
        );
        self::assertSame('语言包消息', $withLabeler->format(format_code(401007), '', null)['message']);
    }

    public function testDifferentLabelerCanReplaceMessage(): void
    {
        $make_formatter = make_formatter(['enum' => FormatterTestCode::class]);
        self::assertSame('操作成功', $make_formatter->format(format_code(200101), '', null)['message']);

        $replaced = make_formatter(
            ['enum' => FormatterTestCode::class],
            labeler_for([FormatterTestCode::class => ['LoginSuccess' => '替换消息']])
        );
        self::assertSame('替换消息', $replaced->format(format_code(200101), '', null)['message']);
    }

    public function testFailRejectsSuccessCodeByDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fail() requires a 5xx response code, got 200.');

        (api_response())->fail(null, '失败消息', 200);
    }

    public function testErrorRejectsSuccessCodeByDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error() requires a 4xx response code, got 200.');

        (api_response())->error(null, '请求失败', 200);
    }

    public function testSuccessRejectsFailureCodeByDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('success() requires a 1xx/2xx response code, got 500.');

        (api_response())->success(['id' => 1], '', 500);
    }

    public function testCoercePolicyNormalizesIntentMismatch(): void
    {
        $response = (api_response(['code_policy' => 'coerce']))->error(null, '请求失败', 200);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame(400, $payload['code']);
        self::assertSame('error', $payload['status']);
    }

    public function testStrictCodeRejectsIntentMismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fail() requires a 5xx response code, got 200.');

        (api_response(['code_policy' => 'strict']))->fail(null, '失败消息', 200);
    }

    public function testStrictCodeRejectsWrongFailureSegment(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error() requires a 4xx response code, got 500.');

        (api_response(['code_policy' => 'strict']))->error(null, '请求失败', 500);
    }

    public function testStrictCodeRejectsNonRedirectCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('redirect() requires a 3xx response code, got 200.');

        (api_response(['code_policy' => 'strict']))->redirect([], '', 200);
    }
    /** @return array<string, mixed> */
    private function defaultConfig(): array
    {
        $config = require __DIR__ . '/../../src/config.php';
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

    /**
     * 分页器方法在 think-orm v3 / v4 之间存在性不同，按运行时实际能力判断。
     *
     * @param Paginator<mixed> $paginator
     */
    private function paginatorSupports(Paginator $paginator, string $method): bool
    {
        return in_array($method, get_class_methods($paginator), true);
    }
}

enum SelfDescribingCode: int implements DescribedEnum
{
    case Expired = 401007;

    public function responseDescription(EnumLabeler $make_labels, string $locale = 'enums'): ?string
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
