<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\http;

use think\Cookie;
use think\response\Json;

final class JsonResponse extends Json
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(Cookie $cookie, array $payload, int $code = 200)
    {
        parent::__construct($cookie, $payload, $code);
    }

    #[\Override]
    public function getContent(): string
    {
        // send() 读取的是 getContent()，且结果会被父类缓存；
        // 构造后调用 code(204) 时缓存可能已存在，因此在此处兜底。
        if (in_array($this->code, [204, 205], true)) {
            return '';
        }

        return parent::getContent();
    }

    #[\Override]
    protected function output($data): string
    {
        if (in_array($this->code, [204, 205], true)) {
            return '';
        }

        return parent::output($data);
    }
}
