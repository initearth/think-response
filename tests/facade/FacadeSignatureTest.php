<?php

declare(strict_types=1);

namespace tests\facade;

use Initearth\ThinkResponse\facade\Response as ResponseFacade;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

final class FacadeSignatureTest extends TestCase
{
    public function testFacadeDocblockMatchesResponseMethods(): void
    {
        $docblock = (string) (new ReflectionClass(ResponseFacade::class))->getDocComment();
        self::assertSame(5, preg_match_all(
            '/@method static \w+ (\w+)\(([^)]*)\)/',
            $docblock,
            $matches,
            PREG_SET_ORDER
        ));

        $documented = [];
        foreach ($matches as $match) {
            preg_match_all('/(?:^|,)\s*([^$]+?)\s+\$/', $match[2], $parameters);
            $types = [];
            foreach ($parameters[1] as $type) {
                $types[] = preg_replace('/<.*>/', '', trim($type)) ?? '';
            }
            $documented[$match[1]] = $types;
        }

        foreach (['success', 'redirect', 'error', 'fail', 'html'] as $methodName) {
            $method = new ReflectionMethod(Response::class, $methodName);
            $actual = array_map(
                static fn (ReflectionParameter $parameter): string => (string) $parameter->getType(),
                $method->getParameters()
            );

            self::assertArrayHasKey($methodName, $documented);
            self::assertSame($actual, $documented[$methodName], $methodName);
        }
    }
}
