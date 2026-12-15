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
use think\Request;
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
            $template,
            $code
        );

        return $response->assign($vars)->header($headers)->options($options);
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function createJump(
        bool $success,
        string $message,
        ?string $url,
        int $wait,
        array $headers,
        array $options
    ): ViewResponse {
        $target  = $this->jumpTarget($url, $success);
        $seconds = max(0, $wait);
        $config  = json_encode([
            'url'  => $target['url'],
            'back' => $target['back'],
            'wait' => $seconds,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($config === false) {
            throw new ResponseException('Unable to encode jump configuration.');
        }

        if ($target['back']) {
            $hint = $seconds > 0 ? $seconds . ' 秒后返回上一页' : '正在返回上一页';
        } elseif ($target['url'] !== '') {
            $hint = $seconds > 0 ? $seconds . ' 秒后自动跳转' : '正在跳转';
        } else {
            $hint = '';
        }

        return $this->createHtml($this->jumpTemplate(), [
            'code' => $success ? 1 : 0,
            'msg'  => $message,
            'url'  => $target['url'],
            'wait' => $seconds,
            'back' => $target['back'],
            'jump' => $config,
            'hint' => $hint,
        ], 200, $headers, $options);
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

    /**
     * @return array{url: string, back: bool}
     */
    private function jumpTarget(?string $url, bool $success): array
    {
        if ($url === null) {
            return $success
                ? ['url' => $this->sameOriginReferer(), 'back' => false]
                : ['url' => '', 'back' => true];
        }

        $url = trim($url);

        return $url === '' || !self::safeUrl($url)
            ? ['url' => '', 'back' => false]
            : ['url' => $url, 'back' => false];
    }

    private function sameOriginReferer(): string
    {
        $request = $this->app['request'];
        if (!$request instanceof Request) {
            return '';
        }

        $referer = $request->header('referer');
        if (!is_string($referer) || !self::safeUrl($referer)) {
            return '';
        }

        $source  = parse_url($referer);
        $current = parse_url($request->domain());
        if (!is_array($source) || !is_array($current)) {
            return '';
        }

        return strtolower($source['scheme'] ?? '') === strtolower($current['scheme'] ?? '')
            && strtolower($source['host'] ?? '') === strtolower($current['host'] ?? '')
            && ($source['port'] ?? null) === ($current['port'] ?? null)
            ? $referer
            : '';
    }

    private static function safeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }
        if (str_starts_with($url, '//') || str_starts_with($url, '\\')) {
            return false;
        }
        if (preg_match('/^([A-Za-z][A-Za-z0-9+.-]*):/', $url, $matches) === 1) {
            return in_array(strtolower($matches[1]), ['http', 'https'], true);
        }

        return true;
    }

    private function jumpTemplate(): string
    {
        if ($this->config->templatePath !== '') {
            $custom = rtrim($this->config->templatePath, '/\\') . DIRECTORY_SEPARATOR . 'dispatch_jump.html';
            if (is_file($custom)) {
                return $custom;
            }
        }

        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tpl' . DIRECTORY_SEPARATOR . 'dispatch_jump.html';
    }

    private function templatePath(): string
    {
        $builtIn = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tpl' . DIRECTORY_SEPARATOR;

        return $this->config->templatePath === ''
            ? $builtIn
            : rtrim($this->config->templatePath, '/\\') . DIRECTORY_SEPARATOR;
    }
}
