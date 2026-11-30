<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Support;

use Initearth\enum\think\support\traits\EnumEnhance;
use Initearth\ThinkResponse\Support\Formatter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use think\facade\Lang;
use think\Paginator;

final class FormatterTest extends TestCase
{
    protected function setUp(): void
    {
        Lang::$messages = [];
        Lang::$source = [];
    }

    protected function tearDown(): void
    {
        Lang::$messages = [];
        Lang::$source = [];
    }

    public function testFormatSuccess(): void
    {
        $formatter = new Formatter(require __DIR__ . '/../../config/response.php');

        $result = $formatter->format(['id' => 1], '', 200101);

        self::assertSame('success', $result['status']);
        self::assertSame(200101, $result['code']);
        self::assertSame('操作成功', $result['message']);
        self::assertSame(['id' => 1], $result['data']);
        self::assertEquals((object) [], $result['error']);
    }

    public function testFormatFail(): void
    {
        $formatter = new Formatter(require __DIR__ . '/../../config/response.php');

        $result = $formatter->format(null, '参数错误', 404001, ['email' => ['邮箱不能为空']], true);

        self::assertSame('error', $result['status']);
        self::assertSame(404001, $result['code']);
        self::assertSame('参数错误', $result['message']);
        self::assertEquals((object) [], $result['data']);
        self::assertSame(['email' => ['邮箱不能为空']], $result['error']);
    }

    public function testExplicitMessageTakesPriority(): void
    {
        $formatter = new Formatter([
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $formatter->format(null, '显式消息', 200101);

        self::assertSame('显式消息', $result['message']);
    }

    public function testLangMessageTakesPriorityOverConfig(): void
    {
        Lang::$messages[strtolower('enums.' . FormatterTestCode::class . '.200101')] = '语言包消息';
        $formatter = new Formatter([
            'enum'            => FormatterTestCode::class,
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $formatter->format(null, '', 200101);

        self::assertSame('语言包消息', $result['message']);
    }

    public function testLangMessageLoadsOnDemand(): void
    {
        $key = strtolower('enums.' . FormatterTestCode::class . '.200101');
        Lang::$source[$key] = '按需加载消息';
        self::assertFalse(Lang::has($key), '语言项尚未加载');

        $formatter = new Formatter(['enum' => FormatterTestCode::class]);
        $result = $formatter->format(null, '', 200101);

        self::assertSame('按需加载消息', $result['message']);
    }

    public function testConfigMessageTakesPriorityOverStatus(): void
    {
        $formatter = new Formatter([
            'messages'        => [200101 => '配置消息'],
            'default_message' => ['success' => '默认消息'],
        ]);

        $result = $formatter->format(null, '', 200101);

        self::assertSame('配置消息', $result['message']);
    }

    public function testDefaultMessageFallback(): void
    {
        $formatter = new Formatter([
            'messages'        => [],
            'default_message' => ['success' => '成功兜底', 'fail' => '失败兜底'],
        ]);

        self::assertSame('成功兜底', $formatter->format(null, '', 402001)['message']);
        self::assertSame('失败兜底', $formatter->format(null, '', 402001, null, true)['message']);
    }

    public function testEmptyDataBecomesObject(): void
    {
        $formatter = new Formatter();

        self::assertEquals((object) [], $formatter->format([], '', 200)['data']);
        self::assertEquals((object) [], $formatter->format(null, '', 200)['data']);
    }

    public function testFieldAliasAndHidden(): void
    {
        $formatter = new Formatter([
            'fields' => [
                'message' => ['show' => true, 'alias' => 'msg'],
                'error'   => ['show' => false],
            ],
        ]);

        $result = $formatter->format(['id' => 1], '操作成功', 200);

        self::assertArrayNotHasKey('message', $result);
        self::assertSame('操作成功', $result['msg']);
        self::assertArrayNotHasKey('error', $result);
    }

    public function testNestedFieldAlias(): void
    {
        $paginator = $this->createStub(Paginator::class);
        $paginator->method('items')->willReturn([['id' => 1]]);
        $paginator->method('count')->willReturn(1);
        $paginator->method('listRows')->willReturn(10);
        $paginator->method('currentPage')->willReturn(1);
        $paginator->method('lastPage')->willReturn(1);
        $paginator->method('total')->willReturn(1);
        $paginator->method('hasMore')->willReturn(false);

        $formatter = new Formatter([
            'fields' => [
                'data.data' => ['show' => true, 'alias' => 'data.list'],
            ],
        ]);

        $result = $formatter->format($paginator, '', 200);

        self::assertSame([['id' => 1]], $result['data']['list']);
        self::assertArrayHasKey('meta', $result['data']);
    }

    public function testPaginate(): void
    {
        $paginator = $this->createStub(Paginator::class);
        $paginator->method('items')->willReturn([['id' => 1]]);
        $paginator->method('count')->willReturn(1);
        $paginator->method('listRows')->willReturn(10);
        $paginator->method('currentPage')->willReturn(2);
        $paginator->method('lastPage')->willReturn(3);
        $paginator->method('total')->willReturn(21);
        $paginator->method('hasMore')->willReturn(true);

        $formatter = new Formatter(require __DIR__ . '/../../config/response.php');
        $result = $formatter->format($paginator, '', 200);

        self::assertSame([['id' => 1]], $result['data']['data']);
        self::assertSame(1, $result['data']['meta']['pagination']['count']);
        self::assertSame(10, $result['data']['meta']['pagination']['per_page']);
        self::assertSame(2, $result['data']['meta']['pagination']['current_page']);
        self::assertSame(3, $result['data']['meta']['pagination']['last_page']);
        self::assertSame(21, $result['data']['meta']['pagination']['total']);
        self::assertSame(3, $result['data']['meta']['pagination']['total_pages']);
        self::assertTrue($result['data']['meta']['pagination']['has_more']);
        self::assertArrayHasKey('links', $result['data']['meta']['pagination']);
    }

    public function testNoContentHasEmptyBody(): void
    {
        $response = (new Formatter())->success([], '', 204);

        self::assertSame(204, $response->getCode());
        self::assertSame('', $response->getContent());
    }

    public function testStringErrorIsNormalized(): void
    {
        $result = (new Formatter())->format(null, '', 500, 'boom', true);

        self::assertSame(['message' => 'boom'], $result['error']);
    }

    public function testInvalidCodeFallsBackTo500(): void
    {
        $result = (new Formatter())->format(null, '', 999999);

        self::assertSame(500, $result['code']);
        self::assertSame('fail', $result['status']);
    }

    public function testStrictCodeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Formatter(['strict_code' => true]))->format(null, '', 999999);
    }

    public function testDuplicateAliasThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Formatter([
            'fields' => [
                'message' => ['show' => true, 'alias' => 'code'],
                'code'    => ['show' => true, 'alias' => 'code'],
            ],
        ]);
    }

    public function testSwappedFieldAliasesKeepBothFields(): void
    {
        $formatter = new Formatter([
            'fields' => [
                'status'  => ['show' => true, 'alias' => 'code'],
                'code'    => ['show' => true, 'alias' => 'status'],
                'message' => ['show' => true, 'alias' => 'message'],
            ],
        ]);

        $result = $formatter->format(['id' => 1], 'ok', 200);

        self::assertSame('success', $result['code']);
        self::assertSame(200, $result['status']);
        self::assertSame('ok', $result['message']);
        self::assertSame(['id' => 1], $result['data']);
    }

    public function testEnumBasedMessage(): void
    {
        Lang::$messages[strtolower('enums.' . FormatterTestCode::class . '.200101')] = '枚举消息';

        $formatter = new Formatter(['enum' => FormatterTestCode::class]);
        $result = $formatter->format(null, '', FormatterTestCode::LoginSuccess);

        self::assertSame('枚举消息', $result['message']);
        self::assertSame(200101, $result['code']);
    }

    public function testFindsMessageFromSecondEnum(): void
    {
        Lang::$messages[strtolower('enums.' . SecondaryFormatterTestCode::class . '.401006')] = '令牌需要刷新';

        $formatter = new Formatter([
            'enum' => [FormatterTestCode::class, SecondaryFormatterTestCode::class],
        ]);

        self::assertSame('令牌需要刷新', $formatter->format(null, '', 401006)['message']);
    }

    public function testFirstEnumWinsWhenCodeDuplicated(): void
    {
        Lang::$messages[strtolower('enums.' . FormatterTestCode::class . '.200101')] = '主枚举';
        Lang::$messages[strtolower('enums.' . SecondaryFormatterTestCode::class . '.200101')] = '次枚举';

        $formatter = new Formatter([
            'enum' => [FormatterTestCode::class, SecondaryFormatterTestCode::class],
        ]);

        self::assertSame('主枚举', $formatter->format(null, '', 200101)['message']);
    }

    public function testInvalidEnumConfigThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Formatter(['enum' => [\stdClass::class]]);
    }
}

enum FormatterTestCode: int
{
    use EnumEnhance;

    case LoginSuccess = 200101;
}

enum SecondaryFormatterTestCode: int
{
    use EnumEnhance;

    case LoginSuccess = 200101;
    case TokenNeedsRefresh = 401006;
}
