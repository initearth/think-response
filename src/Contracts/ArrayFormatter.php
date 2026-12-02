<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

use BackedEnum;
use think\Paginator;

interface ArrayFormatter
{
    /** @return array<string, mixed> */
    public function format(mixed $data = null, string $message = '', BackedEnum|int $code = 200, mixed $errors = null): array;

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array;
}
