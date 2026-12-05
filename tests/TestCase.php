<?php

declare(strict_types=1);

namespace tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * 全部测试的公共基类，提供项目根目录等通用能力。
 */
abstract class TestCase extends PHPUnitTestCase
{
    /**
     * 项目根目录绝对路径。
     */
    protected function root(): string
    {
        return dirname(__DIR__);
    }
}
