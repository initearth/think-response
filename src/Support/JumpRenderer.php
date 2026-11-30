<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use Initearth\ThinkResponse\Contracts\JumpRenderer as JumpRendererContract;
use JsonException;
use think\Container;
use think\facade\Route;
use think\Request;
use think\Response as ThinkResponse;

class JumpRenderer implements JumpRendererContract
{
    private const int HTML_ESCAPE_FLAGS = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5;

    private const int JSON_FLAGS = JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_APOS
        | JSON_HEX_AMP
        | JSON_HEX_QUOT
        | JSON_THROW_ON_ERROR;

    public function __construct(protected array $config = [])
    {
    }

    public function isHtml(): bool
    {
        return RequestNegotiation::wantsHtml($this->request());
    }

    public function render(array $payload, ?string $url, ?bool $back, int $wait, array $headers): ThinkResponse
    {
        $status = (string) ($payload['status'] ?? 'success');
        $failed = $status !== 'success';

        if ($back === true) {
            $url  = '';
        } elseif ($url !== null) {
            $url = $this->resolveUrl($url);
        } elseif ($failed) {
            $back = true;
            $url  = '';
        } else {
            $url = $this->resolveSuccessUrl(null);
        }

        $vars = $this->viewData($payload, $url, $wait, $back === true, $status);
        $key  = $failed ? 'error_tmpl' : 'success_tmpl';

        return $this->renderTemplate($this->template($key), $vars, $headers);
    }

    public function redirect(string $url, int $code, array $with, bool $safe): ThinkResponse
    {
        if ($safe) {
            $url = $this->resolveUrl($url);
        } else {
            $url = $this->filterUrl($url) ?? '';
        }

        /** @var \think\response\Redirect $redirect */
        $redirect = ThinkResponse::create($url, 'redirect');

        return $redirect->code($code)->with($with);
    }

    protected function resolveSuccessUrl(?string $url): string
    {
        if ($url === null) {
            $referer = $this->requestReferer();

            return $referer !== '' && $this->isAllowedReferer($referer)
                ? $referer
                : $this->defaultJumpUrl();
        }

        if ($url === '') {
            return '';
        }

        return $this->resolveUrl($url);
    }

    protected function resolveUrl(string $url): string
    {
        $url = $this->filterUrl($url);

        if ($url === '' || !$this->isAllowedRedirectUrl($url)) {
            return '';
        }

        return $this->buildJumpUrl($url);
    }

    protected function requestReferer(): string
    {
        $referer = $this->request()->server('HTTP_REFERER', '');

        if (!is_string($referer)) {
            return '';
        }

        return $this->filterUrl($referer) ?? '';
    }

    protected function isAllowedReferer(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return false;
        }

        $host = strtolower($host);
        if ($host === strtolower($this->request()->host(true))) {
            return true;
        }

        $allowed = $this->config['allowed_referer_hosts'] ?? [];
        if (!is_array($allowed)) {
            return false;
        }

        foreach ($allowed as $item) {
            if (is_string($item) && $host === strtolower($item)) {
                return true;
            }
        }

        return false;
    }

    protected function isAllowedRedirectUrl(string $url): bool
    {
        $allowed = $this->config['allowed_redirect_hosts'] ?? [];
        if (!is_array($allowed) || $allowed === []) {
            return true;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return true;
        }

        $host = strtolower($host);
        if ($host === $this->normalizedRequestHost()) {
            return true;
        }

        foreach ($allowed as $item) {
            if (is_string($item) && $host === strtolower($item)) {
                return true;
            }
        }

        return false;
    }

    protected function normalizedRequestHost(): string
    {
        $host = $this->request()->host(true);
        $normalized = parse_url('http://' . $host, PHP_URL_HOST);

        return strtolower(is_string($normalized) && $normalized !== '' ? $normalized : $host);
    }

    protected function defaultJumpUrl(): string
    {
        $default = $this->config['default_url'] ?? '/';

        if (!is_string($default) || $default === '') {
            return '';
        }

        return $this->resolveUrl($default);
    }

    protected function template(string $key): string
    {
        $template = $this->config[$key] ?? null;

        return is_string($template) && $template !== '' && is_file($template)
            ? $template
            : JumpTemplate::default();
    }

    protected function viewData(array $payload, string $url, int $wait, bool $back, string $fallbackStatus): array
    {
        $status  = (string) ($payload['status'] ?? $fallbackStatus);
        $code    = (int) ($payload['code'] ?? ($status === 'success' ? 200 : 500));
        $message = $payload['message'] ?? '';

        if (is_array($message) || is_object($message) || is_resource($message)) {
            try {
                $message = json_encode($message, self::JSON_FLAGS);
            } catch (JsonException) {
                $message = '';
            }
        }

        try {
            $urlJson = json_encode($url, self::JSON_FLAGS);
        } catch (JsonException) {
            $urlJson = '""';
        }

        return [
            'response' => [
                'status'  => $status,
                'code'    => $code,
                'message' => htmlspecialchars((string) $message, self::HTML_ESCAPE_FLAGS, 'UTF-8'),
                'data'    => $payload['data'] ?? null,
                'error'   => $payload['error'] ?? (object) [],
            ],
            'meta'     => [
                'jump' => [
                    'url'     => htmlspecialchars($url, self::HTML_ESCAPE_FLAGS, 'UTF-8'),
                    'urlJson' => $urlJson,
                    'wait'    => max(0, $wait),
                    'back'    => $back,
                ],
            ],
        ];
    }

    protected function renderTemplate(string $template, array $vars, array $headers): ThinkResponse
    {
        /** @var \think\response\View $view */
        $view = ThinkResponse::create($template, 'view');

        return $view->assign($vars)
            ->header($headers);
    }

    protected function request(): Request
    {
        /** @var Request $request */
        $request = Container::getInstance()->make('request');

        return $request;
    }

    protected function filterUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        if (preg_match('/[\x00-\x20\x7F]/', $url) === 1) {
            return '';
        }

        if (str_starts_with($url, '//') || str_starts_with($url, '/\\') || str_starts_with($url, '\\')) {
            return '';
        }

        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $url, $matches) === 1
            && !in_array(strtolower($matches[1]), ['http', 'https'], true)) {
            return '';
        }

        return $url;
    }

    protected function buildJumpUrl(string $url): string
    {
        if (str_contains($url, '://')
            || str_starts_with($url, '/')
            || str_starts_with($url, '?')
            || str_starts_with($url, '#')
            || str_starts_with($url, './')
            || str_starts_with($url, '../')) {
            return $url;
        }

        return (string) Route::buildUrl($url);
    }
}
