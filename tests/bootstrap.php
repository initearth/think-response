<?php

declare(strict_types=1);

use think\App;
use think\Container;
use think\Lang;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "请先运行 composer install\n");
    exit(1);
}

require $autoload;

$app = new App(dirname(__DIR__));
$lang = new Lang($app);
$lang->setLangSet('zh-cn');
Container::getInstance()->instance('lang', $lang);

require __DIR__ . '/functions.php';
