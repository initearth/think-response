<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\command\ConfigCommand;
use Initearth\ThinkResponse\contract\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\support\EnumLabelerAdapter;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\exception\Handle as ThinkHandle;
use think\facade\Log;
use think\Service as BaseService;
use Throwable;

final class Service extends BaseService
{
    public function register(): void
    {
        $config = ResponseConfig::fromArray($this->configArray('think_response'));
        $this->app->instance(ResponseConfig::class, $config);
        // 工厂注册为单例：模板视图实例在进程内复用，避免每次渲染重建模板引擎。
        $this->app->instance(ResponseFactory::class, new ResponseFactory($this->app, $config));

        $this->app->bind(EnumLabeler::class, static function (App $app): EnumLabeler {
            $i18n = $app->make(EnumI18n::class);
            if (!$i18n instanceof EnumI18n) {
                throw new ResponseException(EnumI18n::class . ' binding is missing or invalid.');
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

        $policy = $config->exception->handler;

        if ($policy === ExceptionHandlerPolicy::SKIP) {
            return;
        }

        // 框架自身从不绑定 think\exception\Handle，
        // 因此 bound() 为真意味着宿主在 app/provider.php 中自定义过。
        $hostBound = $this->app->bound(ThinkHandle::class);

        if ($hostBound && $policy === ExceptionHandlerPolicy::AUTO) {
            $this->warn(
                '[think-response] 宿主已绑定 think\exception\Handle，未接管异常处理；'
                . '如需接管请将 exception.handler 设为 replace。'
            );

            return;
        }

        if ($hostBound) {
            $this->warn('[think-response] 已按 exception.handler=replace 覆盖宿主异常处理器。');
        }

        $this->app->bind(ThinkHandle::class, Handle::class);
        $this->app->delete(ThinkHandle::class);
    }

    /**
     * 记录接管策略告警；日志不可用时静默跳过，不影响应用启动。
     */
    private function warn(string $message): void
    {
        try {
            Log::warning($message);
        } catch (Throwable) {
            // 日志不可用不应阻断启动流程。
        }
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
