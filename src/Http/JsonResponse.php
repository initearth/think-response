<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Http;

use LogicException;
use think\Response as ThinkResponse;
use think\response\Json;

final class JsonResponse extends Json
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function make(array $payload, int $code = 200): self
    {
        $response = ThinkResponse::create($payload, self::class, $code);

        if (!$response instanceof self) {
            throw new LogicException('Unable to create think-response JSON response.');
        }

        return $response;
    }

    #[\Override]
    protected function output($data): string
    {
        if (in_array($this->code, [204, 205], true)) {
            return '';
        }

        return parent::output($data);
    }

    /** @param array<mixed> $header */
    #[\Override]
    public function header(array $header = []): static
    {
        return parent::header($header);
    }

    /** @param array<mixed> $options */
    #[\Override]
    public function options(array $options = []): static
    {
        return parent::options($options);
    }

    #[\Override]
    public function code(int $code): static
    {
        return parent::code($code);
    }
}
