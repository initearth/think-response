<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkEnums\support\EnumEnhance;
use Initearth\ThinkResponse\support\EnumLabelerAdapter;
use tests\TestCase;
use think\App;
use think\Lang;

final class EnumLabelerAdapterTest extends TestCase
{
    public function testLabelReturnsLanguagePackText(): void
    {
        self::assertSame('登录成功', $this->adapter()->label(AdapterTestCode::LoginSuccess, 'enums'));
    }

    public function testLabelReturnsBuiltInEnumText(): void
    {
        self::assertSame('服务繁忙', $this->adapter()->label(AdapterTestCode::ServerBusy, 'enums'));
    }

    public function testLabelKeepsTextEqualToCaseNameFallback(): void
    {
        // 文案恰好等于 case 名格式化结果时，仍属于「已配置文案」，不应被误判为未配置。
        self::assertSame('Login Success', $this->adapter()->label(AdapterTestCode::TitleCaseSuccess, 'enums'));
    }

    public function testLabelReturnsNullWhenNoTextConfigured(): void
    {
        self::assertNull($this->adapter()->label(AdapterTestCode::NoText, 'enums'));
    }

    public function testLabelDoesNotThrowWhenUpstreamIsInStrictMode(): void
    {
        self::assertNull($this->adapter(strict: true)->label(AdapterTestCode::NoText, 'enums'));
    }

    public function testLabelReturnsNullForUnknownLocale(): void
    {
        self::assertNull($this->adapter()->label(AdapterTestCode::ServerBusy, 'unknown-group'));
    }

    private function adapter(bool $strict = false): EnumLabelerAdapter
    {
        $app = new App(sys_get_temp_dir());
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');

        $i18n = new EnumI18n(
            $lang,
            dirname(__DIR__) . '/lang',
            256,
            32,
            $strict ? 'strict' : 'fallback'
        );

        return new EnumLabelerAdapter($i18n);
    }
}

enum AdapterTestCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LoginSuccess   = 200101;
    case ServerBusy     = 503001;
    case TitleCaseSuccess = 200102;
    case NoText         = 200103;

    /**
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        if ($group !== EnhancedEnum::DEFAULT_GROUP) {
            return [];
        }

        return [
            'ServerBusy'       => '服务繁忙',
            'TitleCaseSuccess' => 'Login Success',
        ];
    }
}
