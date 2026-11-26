<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

use think\Response as ThinkResponse;

interface JumpRenderer
{
    public function isHtml(): bool;

    public function render(array $payload, ?string $url, ?bool $back, int $wait, array $headers): ThinkResponse;

    public function redirect(string $url, int $code, array $with, bool $safe): ThinkResponse;
}
