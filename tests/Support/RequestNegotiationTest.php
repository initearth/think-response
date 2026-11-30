<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Support;

use Initearth\ThinkResponse\Support\RequestNegotiation;
use PHPUnit\Framework\TestCase;
use think\Request;

final class RequestNegotiationTest extends TestCase
{
    public function testAcceptHeaderSelectsJson(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'application/json']);

        self::assertTrue(RequestNegotiation::wantsJson($request));
        self::assertFalse(RequestNegotiation::wantsHtml($request));
    }

    public function testHtmlAcceptHeaderSelectsHtml(): void
    {
        $request = (new Request())->withHeader(['Accept' => 'text/html']);

        self::assertFalse(RequestNegotiation::wantsJson($request));
        self::assertTrue(RequestNegotiation::wantsHtml($request));
    }
}
