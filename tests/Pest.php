<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Config;
use think\Container;

pest()->extend(TestCase::class)->in('Pest');

/**
 * @param array<string, mixed> $config
 */
function pestApp(array $config = []): App
{
    $app = new App(sys_get_temp_dir());

    $configDouble = new class ($config) extends Config {
        /** @param array<string, mixed> $response */
        public function __construct(private readonly array $response)
        {
            parent::__construct();
        }

        public function get(?string $name = null, mixed $default = null): mixed
        {
            return $name === 'response' ? $this->response : $default;
        }
    };

    $app->instance('config', $configDouble);
    Container::setInstance($app);

    return $app;
}

function pestTranslationProvider(?string $translation = null): TranslationProvider
{
    return new class ($translation) implements TranslationProvider {
        public function __construct(private readonly ?string $translation)
        {
        }

        public function translate(string $key): ?string
        {
            return $this->translation;
        }

        public function cacheKey(): string
        {
            return 'pest';
        }

        public function identity(): string
        {
            return self::class;
        }
    };
}
