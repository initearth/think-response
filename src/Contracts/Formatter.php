<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

use BackedEnum;
use think\Paginator;
use think\Response as ThinkResponse;

interface Formatter
{
    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): ThinkResponse;

    public function fail(string $message = '', BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = []): ThinkResponse;

    public function format(mixed $data = null, string $message = '', BackedEnum|int $code = 200, mixed $errors = null, bool $failed = false): array;

    public function paginate(Paginator $paginator): array;
}
