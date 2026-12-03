<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use Initearth\ThinkEnums\EnumI18n;
use Initearth\ThinkResponse\command\ConfigCommand;
use Initearth\ThinkResponse\contract\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\support\EnumLabelerAdapter;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\exception\Handle as ThinkHandle;
use think\Service as BaseService;

final class Service extends BaseService
{
    public function register(): void
    {
        $config = ResponseConfig::fromArray($this->configArray('think_response'));
        $this->app->instance(ResponseConfig::class, $config);

        $this->app->bind(EnumLabeler::class, static function (App $app): EnumLabeler {
            $i18n = $app->make(EnumI18n::class);
            if (!$i18n instanceof EnumI18n) {
                throw new \LogicException(EnumI18n::class . ' binding is missing or invalid.');
            }

            return new EnumLabelerAdapter($i18n);
        });
        $this->app->bind(FormatterContract::class, Formatter::class);
        $this->app->bind(ArrayFormatterContract::class, Formatter::class);
        $this->app->bind(Response::class, Response::class);

        $this->registerExceptionHandler($config);
    }

    public function boot(): void
    {
        $this->commands([ConfigCommand::class]);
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

    /**
     * @return array<string, mixed>
     */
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
