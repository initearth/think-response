<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use BackedEnum;
use Initearth\ThinkEnums\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\enums\CodePolicy;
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

    public static function forIntent(BackedEnum|int $value, ResponseStatus $intent, CodePolicy $policy = CodePolicy::Coerce): self
    {
        $code = self::from($value, $policy);

        if ($code->status === $intent) {
            return $code;
        }

        if ($policy === CodePolicy::Strict) {
            throw new InvalidArgumentException(sprintf(
                '%s() requires a %s response code, got %d.',
                $intent->value,
                match ($intent) {
                    ResponseStatus::Success => '1xx/2xx/3xx',
                    ResponseStatus::Error   => '4xx',
                    ResponseStatus::Fail    => '5xx',
                },
                ResponseCode::value($value)
            ));
        }

        return self::from(match ($intent) {
            ResponseStatus::Success => 200,
            ResponseStatus::Error   => 400,
            ResponseStatus::Fail    => 500,
        }, $policy);
    }

    public function isSuccess(): bool
    {
        return $this->status === ResponseStatus::Success;
    }


}
