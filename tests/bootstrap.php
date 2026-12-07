<?php

declare(strict_types=1);

use tests\Support\TestHarness;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "请先运行 composer install\n");
    exit(1);
}

require $autoload;

TestHarness::resetContainer();

require __DIR__ . '/functions.php';
