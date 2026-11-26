<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Contracts\JumpRenderer as JumpRendererContract;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Support\Formatter;
use Initearth\ThinkResponse\Support\JumpRenderer;
use think\exception\Handle as ThinkHandle;
use think\Service as BaseService;
use Throwable;

class Service extends BaseService
{
    public function register(): void
    {
        $this->app->bind(FormatterContract::class, function () {
            return new Formatter((array) $this->app->config->get('response', []));
        });

        $this->app->bind(JumpRendererContract::class, function () {
            return new JumpRenderer((array) $this->app->config->get('response.jump', []));
        });

        $this->app->bind(Response::class, function () {
            return new Response(
                $this->app->make(FormatterContract::class),
                $this->app->make(JumpRendererContract::class)
            );
        });

        $this->registerExceptionHandler();
    }

    protected function registerExceptionHandler(): void
    {
        $config = (array) $this->app->config->get('response.exception', []);

        if (!($config['enable'] ?? true)) {
            return;
        }

        if ((bool) ($config['override'] ?? false) || $this->shouldReplaceDefaultHandler()) {
            $this->app->bind(ThinkHandle::class, Handle::class);
            $this->app->delete(ThinkHandle::class);
        }
    }

    protected function shouldReplaceDefaultHandler(): bool
    {
        if (!$this->app->bound(ThinkHandle::class)) {
            return true;
        }

        try {
            $handler = $this->app->make(ThinkHandle::class);

            return $handler::class === ThinkHandle::class;
        } catch (Throwable) {
            return true;
        }
    }
}
