<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\TemplateView;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\response\View as ViewResponse;

final class ResponseFactory
{
    private readonly App $app;

    private readonly ResponseConfig $config;

    /**
     * 模板视图实例缓存：同一工厂复用同一个模板引擎，避免每次渲染重建。
     */
    private ?TemplateView $view = null;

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
        $response = $this->app->invokeClass(JsonResponse::class, [
            'payload' => $payload,
            'code'    => $code->httpStatus,
        ]);

        if (!$response instanceof JsonResponse) {
            throw new ResponseException('Unable to create think-response JSON response.');
        }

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
        $response = $this->app->invokeClass(ViewResponse::class, [
            'view' => $this->view(),
            'data' => $template === '' ? $this->defaultTemplate() : $template,
            'code' => $code,
        ]);

        if (!$response instanceof ViewResponse) {
            throw new ResponseException('Unable to create think-response HTML template response.');
        }

        return $response->assign($vars)->header($headers)->options($options);
    }

    private function view(): TemplateView
    {
        return $this->view ??= new TemplateView($this->app, ['view_path' => $this->templatePath()]);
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
