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
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function createRaw(mixed $payload, Code $code, array $headers, array $options): JsonResponse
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
     * 每次响应构造独立的 Cookie 实例。
     *
     * Cookie 持有当前 Request 与待发送 cookie 包，容器 make() 会缓存实例；
     * 若跨响应复用，先前设置的 cookie 会随后续响应重复下发。
     */
    private function cookie(): Cookie
    {
        $request = $this->app['request'];
        if (!$request instanceof \think\Request) {
            throw new ResponseException('Unable to resolve think\Request from the container.');
        }

        $config = $this->app->config->get('cookie', []);
        if (!is_array($config)) {
            $config = [];
        }

        return new Cookie($request, $config);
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
