<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Support\Formatter;
use Initearth\ThinkResponse\Support\Formatting\DataNormalizer;
use Initearth\ThinkResponse\Support\Formatting\MessageResolver;
use Initearth\ThinkResponse\Support\Formatting\PaginationFormatter;
use Initearth\ThinkResponse\Support\Formatting\ResponseFactory;
use Initearth\ThinkResponse\Tests\Stubs\TranslationProvider as LangStubProvider;
use Initearth\ThinkResponse\Value\ResponseConfig;
use think\App;
use think\Container;
use think\Cookie;
use think\Request;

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

if (!function_exists('jsonResponse')) {
    /** @param array<string, mixed> $payload */
    function jsonResponse(array $payload = [], int $code = 200): JsonResponse
    {
        return new JsonResponse(new Cookie(new Request()), $payload, $code);
    }
}

if (!function_exists('formatter')) {
    /** @param array<string, mixed> $config */
    function formatter(array $config = [], ?TranslationProvider $provider = null): Formatter
    {
        $config        = ResponseConfig::fromArray($config);
        $translations  = translations($provider);
        $descriptions  = descriptions($provider);
        $normalizer    = new DataNormalizer($descriptions, $config);
        $messages      = new MessageResolver($config, $translations, $descriptions);
        $pagination    = new PaginationFormatter($normalizer);
        $responses     = new ResponseFactory(new App(sys_get_temp_dir()), $config);

        return new Formatter($config, $messages, $normalizer, $pagination, $responses);
    }
}
