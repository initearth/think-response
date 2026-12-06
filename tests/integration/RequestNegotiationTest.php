<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkResponse\support\RequestNegotiation;
use tests\TestCase;
use think\Request;

final class RequestNegotiationTest extends TestCase
{
    public function testAcceptHeaderSelectsJson(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'application/json']);

        self::assertTrue(RequestNegotiation::wantsJson($request));
    }

    public function testHtmlAcceptHeaderDoesNotSelectJson(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'text/html']);

        self::assertFalse(RequestNegotiation::wantsJson($request));
    }

    public function testVendorJsonMediaTypeSelectsJson(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'application/vnd.api+json']);

        self::assertTrue(RequestNegotiation::wantsJson($request));
    }

    public function testZeroQualityJsonIsIgnored(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'application/json;q=0, text/html;q=1']);

        self::assertFalse(RequestNegotiation::wantsJson($request));
    }

    public function testMalformedQualityIsIgnored(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'application/json;q=1.2.3, text/html;q=1']);

        self::assertFalse(RequestNegotiation::wantsJson($request));
    }

    public function testQualityAboveOneIsIgnored(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'application/json;q=2']);

        self::assertFalse(RequestNegotiation::wantsJson($request));
    }

    public function testWildcardDoesNotSelectJson(): void
    {
        $request = (new Request())->withHeader(['Accept' => '*/*']);

        self::assertFalse(RequestNegotiation::wantsJson($request));
    }
}
