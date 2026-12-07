<?php

declare(strict_types=1);

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\value\Code;
use tests\Support\TestHarness;
use think\App;
use think\response\View as ViewResponse;

if (!function_exists('make_labels')) {
    function make_labels(?EnumLabeler $labeler = null): EnumLabeler
    {
        return TestHarness::labels($labeler);
    }
}

if (!function_exists('format_code')) {
    function format_code(BackedEnum|int $code, string $policy = 'strict'): Code
    {
        return TestHarness::formatCode($code, $policy);
    }
}

if (!function_exists('create_json_response')) {
    /** @param array<string, mixed> $payload */
    function create_json_response(array $payload = [], int $code = 200): JsonResponse
    {
        return TestHarness::jsonResponse($payload, $code);
    }
}

if (!function_exists('create_html_response')) {
    function create_html_response(string $template = '', int $code = 200): ViewResponse
    {
        return TestHarness::htmlResponse($template, $code);
    }
}

if (!function_exists('make_formatter')) {
    /** @param array<string, mixed> $config */
    function make_formatter(array $config = [], ?EnumLabeler $labeler = null): Formatter
    {
        return TestHarness::formatter($config, $labeler);
    }
}

if (!function_exists('api_response')) {
    /** @param array<string, mixed> $config */
    function api_response(array $config = [], ?EnumLabeler $labeler = null): Response
    {
        return TestHarness::response($config, $labeler);
    }
}

if (!function_exists('create_test_app')) {
    /** @param array<string, mixed> $config */
    function create_test_app(array $config = []): App
    {
        return TestHarness::app($config);
    }
}

if (!function_exists('stub_labeler')) {
    function stub_labeler(?string $label = null): EnumLabeler
    {
        return TestHarness::stubLabeler($label);
    }
}

if (!function_exists('labeler_for')) {
    /** @param array<class-string, array<string, string>> $map */
    function labeler_for(array $map): EnumLabeler
    {
        return TestHarness::labelerFor($map);
    }
}

if (!function_exists('throwing_labeler')) {
    function throwing_labeler(): EnumLabeler
    {
        return TestHarness::throwingLabeler();
    }
}
