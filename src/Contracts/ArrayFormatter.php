<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

use BackedEnum;
use think\Paginator;

interface ArrayFormatter
{
    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @return array<string, mixed>
     */
    public function format(
        array|object|bool|int|float|string|null $data = null,
        string $message = '',
        BackedEnum|int $code = 200,
        array|object|bool|int|float|string|null $errors = null
    ): array;

    /**
     * @param Paginator<array<array-key, mixed>|object|bool|int|float|string|null> $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array;
}
