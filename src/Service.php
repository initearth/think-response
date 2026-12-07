<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\command\ConfigCommand;
use Initearth\ThinkResponse\contract\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\support\NullEnumLabeler;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use think\App;
use think\exception\Handle as ThinkHandle;
use think\facade\Log;
use think\Request;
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

        $this->app->bind(EnumLabeler::class, function (App $app): EnumLabeler {
            try {
                $labeler = $app->make(EnumI18n::class);
                if ($labeler instanceof EnumLabeler) {
                    return $labeler;
                }
            } catch (Throwable $e) {
                $this->warn('[think-response] 枚举文案服务不可用，已降级为内置兜底文案：' . $e->getMessage());

                return new NullEnumLabeler();
            }

            $this->warn('[think-response] ' . EnumI18n::class . ' 绑定缺失或无效，已降级为内置兜底文案。');

            return new NullEnumLabeler();
        });
        $this->app->bind(ResponseContext::class, function (App $app): ResponseContext {
            try {
                $request = $app->make('request');
                if (!$request instanceof Request) {
                    return new ResponseContext();
                }

                $locale = $request->param('locale') ?? $request->header('X-Response-Locale');

                return ResponseContext::fromArray(is_string($locale) ? ['locale' => $locale] : []);
            } catch (Throwable) {
                return new ResponseContext();
            }
        });
        $this->app->bind(FormatterContract::class, Formatter::class);
        $this->app->bind(ArrayFormatterContract::class, Formatter::class);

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
     * 记录接管策略告警；日志不可用时回退到 error_log，不影响应用启动。
     */
    private function warn(string $message): void
    {
        try {
            Log::warning($message);
        } catch (Throwable) {
            error_log($message);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function configArray(string $key): array
    {
        // 顶层键需从完整配置读取：Config::get() 对单段键走 pull(): array，
        // 配置值为字符串等非数组类型时会抛 TypeError。
        $all    = $this->app->config->get();
        $config = is_array($all) ? ($all[$key] ?? []) : [];

        if (!is_array($config)) {
            throw new ResponseException(sprintf('Config [%s] must be an array.', $key));
        }

        $result = [];
        foreach ($config as $name => $value) {
            if (!is_string($name)) {
                throw new ResponseException(sprintf(
                    'Config [%s] must only contain string keys, got %s key.',
                    $key,
                    get_debug_type($name)
                ));
            }

            $result[$name] = $value;
        }

        return $result;
    }
}
