<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use BackedEnum;
use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\response\View as ViewResponse;

final class Response
{
    public function __construct(
        public private(set) FormatterContract $formatter,
        private readonly ResponseFactory $responses,
        private readonly ResponseConfig $config
    ) {
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(
        mixed $data = null,
        string $message = '',
        BackedEnum|int $code = HttpStatusCode::OK->value,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            Code::forIntent($code, ResponseIntent::SUCCESS, $this->config->codePolicy),
            $message,
            $data,
            null,
            $headers,
            $options
        );
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function redirect(
        mixed $data = null,
        string $message = '',
        BackedEnum|int $code = HttpStatusCode::FOUND->value,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            Code::forIntent($code, ResponseIntent::REDIRECT, $this->config->codePolicy),
            $message,
            $data,
            null,
            $headers,
            $options
        );
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function error(
        mixed $errors = null,
        string $message = '',
        BackedEnum|int $code = HttpStatusCode::BAD_REQUEST->value,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            Code::forIntent($code, ResponseIntent::ERROR, $this->config->codePolicy),
            $message,
            null,
            $errors,
            $headers,
            $options
        );
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(
        mixed $errors = null,
        string $message = '',
        BackedEnum|int $code = HttpStatusCode::INTERNAL_SERVER_ERROR->value,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            Code::forIntent($code, ResponseIntent::FAIL, $this->config->codePolicy),
            $message,
            null,
            $errors,
            $headers,
            $options
        );
    }

    /**
     * 返回未经格式化器包装的原始 JSON 数据，供第三方回调等特殊场景使用。
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function json(
        mixed $data = null,
        BackedEnum|int $code = HttpStatusCode::OK->value,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->responses->createRaw(
            $data,
            Code::parse($code, $this->config->codePolicy),
            $headers,
            $options
        );
    }

    /**
     * 渲染成功跳转页：默认沿用同源 Referer，$url 传空字符串表示不跳转。
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function jumpSuccess(
        string $message = '操作成功',
        ?string $url = null,
        int $wait = 3,
        array $headers = [],
        array $options = []
    ): ViewResponse {
        return $this->responses->createJump(true, $message, $url, $wait, $headers, $options);
    }

    /**
     * 渲染失败跳转页：$url 为 null 时页面返回上一页，传空字符串表示不跳转。
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function jumpError(
        string $message = '操作失败',
        ?string $url = null,
        int $wait = 3,
        array $headers = [],
        array $options = []
    ): ViewResponse {
        return $this->responses->createJump(false, $message, $url, $wait, $headers, $options);
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    private function build(
        Code $code,
        string $message,
        mixed $data,
        mixed $errors,
        array $headers,
        array $options
    ): JsonResponse {
        return $this->responses->create(
            $this->formatter->format($code, $message, $data, $errors),
            $code,
            $headers,
            $options
        );
    }
}
