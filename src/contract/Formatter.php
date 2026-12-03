<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

use Initearth\ThinkResponse\value\Code;
use think\Paginator;

interface Formatter
{
    /**
     * @return array<string, mixed>
     */
    public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array;

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array;
}
