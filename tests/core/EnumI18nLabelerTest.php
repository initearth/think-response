<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkEnums\support\EnumEnhance;
use tests\TestCase;
use think\App;
use think\Lang;

final class EnumI18nLabelerTest extends TestCase
{
    public function testTryLabelReturnsLanguagePackText(): void
    {
        self::assertSame('登录成功', $this->labeler()->tryLabel(AdapterTestCode::LoginSuccess, 'enums'));
    }

    public function testTryLabelReturnsBuiltInEnumText(): void
    {
        self::assertSame('服务繁忙', $this->labeler()->tryLabel(AdapterTestCode::ServerBusy, 'enums'));
    }

    public function testTryLabelKeepsTextEqualToCaseNameFallback(): void
    {
        // 文案恰好等于 case 名格式化结果时，仍属于「已配置文案」，不应被误判为未配置。
        self::assertSame('Login Success', $this->labeler()->tryLabel(AdapterTestCode::TitleCaseSuccess, 'enums'));
    }

    public function testTryLabelReturnsNullWhenNoTextConfigured(): void
    {
        self::assertNull($this->labeler()->tryLabel(AdapterTestCode::NoText, 'enums'));
    }

    public function testTryLabelDoesNotThrowWhenUpstreamIsInStrictMode(): void
    {
        self::assertNull($this->labeler(strict: true)->tryLabel(AdapterTestCode::NoText, 'enums'));
    }

    public function testTryLabelReturnsNullForUnknownLocale(): void
    {
        self::assertNull($this->labeler()->tryLabel(AdapterTestCode::ServerBusy, 'unknown-group'));
    }

    private function labeler(bool $strict = false): EnumLabeler
    {
        $app = new App(sys_get_temp_dir());
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');

        return new EnumI18n(
            $lang,
            dirname(__DIR__) . '/lang',
            256,
            32,
            $strict ? 'strict' : 'fallback'
        );
    }
}

enum AdapterTestCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LoginSuccess     = 200101;
    case ServerBusy       = 503001;
    case TitleCaseSuccess = 200102;
    case NoText           = 200103;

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
