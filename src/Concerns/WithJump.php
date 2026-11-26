<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Concerns;

use Initearth\ThinkResponse\Response;
use think\Container;

trait WithJump
{
    protected function html(array $config = []): void
    {
        Container::getInstance()->make(Response::class)->html($config);
    }

    protected function redirect(string $url, int $code = 302, array $with = [], bool $safe = true): void
    {
        Container::getInstance()->make(Response::class)->redirect($url, $code, $with, $safe);
    }
}
