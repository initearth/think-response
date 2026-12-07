<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\TemplateView;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\Cookie;
use think\response\View as ViewResponse;

final class ResponseFactory
{
    private readonly App $app;

    private readonly ResponseConfig $config;

    private ?Cookie $cookie = null;

    public function __construct(App $app, ResponseConfig $config)
    {
        $this->app    = $app;
        $this->config = $config;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function create(array $payload, Code $code, array $headers, array $options): JsonResponse
    {
        $response = new JsonResponse($this->cookie(), $payload, $code->httpStatus);

        return $response->header($headers)->options($options);
    }

    /**
     * @param array<string, mixed> $vars
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function createHtml(
        string $template,
        array $vars,
        int $code,
        array $headers,
        array $options
    ): ViewResponse {
        $response = new ViewResponse(
            $this->cookie(),
            $this->view(),
            $template === '' ? $this->defaultTemplate() : $template,
            $code
        );

        return $response->assign($vars)->header($headers)->options($options);
    }

    /**
     * 每次渲染使用独立的模板视图。
     *
     * 上游 think\Template::fetch() 以 array_merge 累积模板变量且不会清理，
     * 复用视图实例会让上一次渲染的变量泄漏到后续响应，并在常驻进程中持续增长。
     */
    private function view(): TemplateView
    {
        return new TemplateView($this->app, ['view_path' => $this->templatePath()]);
    }

    /**
     * 延迟解析 Cookie：服务注册阶段容器尚未注入 cookie 配置，
     * 首次构造响应时才需要它；同一工厂内复用。
     */
    private function cookie(): Cookie
    {
        if ($this->cookie !== null) {
            return $this->cookie;
        }

        $cookie = $this->app->make(Cookie::class);
        if (!$cookie instanceof Cookie) {
            throw new ResponseException('Unable to resolve think\Cookie from the container.');
        }

        return $this->cookie = $cookie;
    }

    private function templatePath(): string
    {
        $builtIn = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR;

        return $this->config->templatePath === ''
            ? $builtIn
            : rtrim($this->config->templatePath, '/\\') . DIRECTORY_SEPARATOR;
    }

    private function defaultTemplate(): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'response.html';
    }
}
