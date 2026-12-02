<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Support\EnumRegistry;
use Initearth\ThinkResponse\Support\Formatter;
use Initearth\ThinkResponse\Value\ResponseConfig;
use LogicException;
use think\exception\Handle as ThinkHandle;
use think\Service as BaseService;

class Service extends BaseService
{
    public function register(): void
    {
        $source = $this->configArray('response');

        $configured = $source['enum'] ?? [];
        $enums      = is_array($configured)
            ? array_values($configured)
            : ($configured === '' ? [] : [$configured]);

        foreach (EnumRegistry::enums() as $enum) {
            if (!in_array($enum, $enums, true)) {
                $enums[] = $enum;
            }
        }

        $source['enum'] = $enums;

        $config = ResponseConfig::fromArray($source);
        $this->app->instance(ResponseConfig::class, $config);

        $this->app->bind(FormatterContract::class, fn () => new Formatter($config));

        $this->app->bind(Response::class, function () {
            $formatter = $this->app->make(FormatterContract::class);
            if (!$formatter instanceof FormatterContract) {
                throw new LogicException('Unable to resolve the response formatter.');
            }

            return new Response($formatter);
        });

        $this->registerExceptionHandler($config);
    }

    protected function registerExceptionHandler(ResponseConfig $config): void
    {
        if (!$config->exception->enable) {
            return;
        }

        if ($config->exception->override || $this->shouldReplaceDefaultHandler()) {
            $this->app->bind(ThinkHandle::class, Handle::class);
            $this->app->delete(ThinkHandle::class);
        }
    }

    protected function shouldReplaceDefaultHandler(): bool
    {
        if (!$this->app->bound(ThinkHandle::class)) {
            return true;
        }

        return $this->app->getAlias(ThinkHandle::class) === ThinkHandle::class;
    }

    /** @return array<string, mixed> */
    private function configArray(string $key): array
    {
        $config = $this->app->config->get($key, []);
        if (!is_array($config)) {
            return [];
        }

        $result = [];
        foreach ($config as $name => $value) {
            if (is_string($name)) {
                $result[$name] = $value;
            }
        }

        return $result;
    }
}
