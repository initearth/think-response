<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Tests\Stubs\TranslationProvider as LangStubProvider;
use think\Container;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "请先运行 composer install\n");
    exit(1);
}

require $autoload;

if (!class_exists(\think\facade\Lang::class, false)) {
    require __DIR__ . '/Stubs/Lang.php';
}

Container::getInstance()->instance('lang', new \stdClass());

if (!function_exists('translations')) {
    function translations(?TranslationProvider $provider = null): TranslationProvider
    {
        return $provider ?? new LangStubProvider();
    }
}

if (!function_exists('descriptions')) {
    function descriptions(?TranslationProvider $provider = null): EnumDescriptionResolver
    {
        return new EnumDescriptionResolver(translations($provider), new DescriptionCache());
    }
}

if (!function_exists('formatter')) {
    /** @param array<string, mixed> $config */
    function formatter(array $config = [], ?TranslationProvider $provider = null): \Initearth\ThinkResponse\Support\Formatter
    {
        return new \Initearth\ThinkResponse\Support\Formatter(
            \Initearth\ThinkResponse\Value\ResponseConfig::fromArray($config),
            translations($provider),
            descriptions($provider),
        );
    }
}
