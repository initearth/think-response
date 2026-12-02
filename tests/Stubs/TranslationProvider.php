<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Stubs;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider as TranslationProviderContract;
use think\facade\Lang;

final class TranslationProvider implements TranslationProviderContract
{
    public function translate(string $key): ?string
    {
        $message = Lang::get($key);

        return $message !== '' && $message !== $key ? $message : null;
    }

    public function cacheKey(): string
    {
        return md5(serialize([Lang::$messages, Lang::$source]));
    }

    public function identity(): string
    {
        return self::class;
    }
}
