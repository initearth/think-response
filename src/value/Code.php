<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use BackedEnum;
use Initearth\ThinkEnums\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\HttpStatusPolicy;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\ResponseCode;
use InvalidArgumentException;

final readonly class Code
{
    private function __construct(
        public int $value,
        public int $httpStatus,
        public ResponseStatus $status,
    ) {
    }

    public static function from(BackedEnum|int $value, CodePolicy $policy = CodePolicy::Coerce): self
    {
        $code = ResponseCode::value($value);

        if (!ResponseCode::isValid($code)) {
            if ($policy === CodePolicy::Strict) {
                throw new InvalidArgumentException(sprintf('Invalid response code: %d', $code));
            }

            $code = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
        }

        return new self($code, ResponseCode::httpStatus($code), ResponseCode::status($code));
    }

    public static function forIntent(BackedEnum|int $value, bool $success, CodePolicy $policy = CodePolicy::Coerce): self
    {
        $code    = self::from($value, $policy);
        $matches = $success ? $code->isSuccess() : !$code->isSuccess();

        if ($matches) {
            return $code;
        }

        if ($policy === CodePolicy::Strict) {
            throw new InvalidArgumentException(sprintf(
                '%s() requires a %s response code, got %d.',
                $success ? 'success' : 'fail',
                $success ? '1xx/2xx/3xx' : '4xx/5xx',
                ResponseCode::value($value)
            ));
        }

        return self::from($success ? 200 : 500, $policy);
    }

    public function isSuccess(): bool
    {
        return $this->status === ResponseStatus::Success;
    }

    public function httpStatusFor(HttpStatusPolicy $policy): int
    {
        if ($this->isSuccess()) {
            return $this->httpStatus;
        }

        return match ($policy) {
            HttpStatusPolicy::Always200 => 200,
            HttpStatusPolicy::Always500 => 500,
            HttpStatusPolicy::Strict    => $this->httpStatus,
        };
    }
}
