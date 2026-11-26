<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Concerns;

use BackedEnum;
use Initearth\ThinkResponse\Response;
use think\Container;

trait WithJump
{
    protected function html(
        string $message = '',
        mixed $data = null,
        BackedEnum|int $code = 200,
        mixed $errors = null,
        ?string $url = null,
        ?bool $back = null,
        int $wait = 3,
        array $headers = [],
        array $options = []
    ): void {
        Container::getInstance()->make(Response::class)->html(
            $message,
            $data,
            $code,
            $errors,
            $url,
            $back,
            $wait,
            $headers,
            $options
        );
    }

    protected function redirect(string $url, int $code = 302, array $with = [], bool $safe = true): void
    {
        Container::getInstance()->make(Response::class)->redirect($url, $code, $with, $safe);
    }
}
