<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use tests\TestCase;

final class ResponseStatusTest extends TestCase
{
    public function testBuiltInMessagesCoverAllCases(): void
    {
        $names = array_map(static fn (ResponseStatus $case): string => $case->name, ResponseStatus::cases());

        self::assertSame($names, array_keys(ResponseStatus::MESSAGES));
    }

    public function testDefaultMessagesAreEmptyForOtherGroups(): void
    {
        self::assertSame([], ResponseStatus::defaultMessages('custom'));
    }

    public function testLanguagePackWinsOverBuiltInMessages(): void
    {
        self::assertSame('成功', EnumLookup::description(ResponseStatus::SUCCESS, make_labels(), 'enums'));
    }

    public function testEmptyConfiguredDefaultMessageFallsBackToEnumBuiltInText(): void
    {
        // 206 不在内置 HTTP 状态描述表内，default_message 为空时回退到枚举内置文案。
        $result = make_formatter(['default_message' => ['success' => '']])->format(Code::parse(206), '');

        self::assertSame('操作成功', $result['message']);
    }

    public function testConfiguredDefaultMessageWinsOverEnumBuiltInText(): void
    {
        $result = make_formatter(['default_message' => ['success' => '自定义成功']])->format(Code::parse(206), '');

        self::assertSame('自定义成功', $result['message']);
    }

    public function testBuiltInHttpStatusDescriptionWinsOverConfiguredDefaultMessage(): void
    {
        // 内置 HTTP 状态码描述的优先级高于 default_message 兜底。
        $result = make_formatter(['default_message' => ['success' => '自定义成功']])->format(Code::parse(200), '');

        self::assertSame('操作成功', $result['message']);
    }
}
