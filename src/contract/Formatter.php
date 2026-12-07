<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

use Initearth\ThinkResponse\value\Code;

interface Formatter
{
    /**
     * @return array<string, mixed>
     */
    public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array;
}
