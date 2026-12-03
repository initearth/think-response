<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\exception;

use Initearth\ThinkResponse\enums\ExceptionJsonMode;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\ExceptionMapper;
use Initearth\ThinkResponse\support\RequestNegotiation;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\exception\Handle as BaseHandle;
use think\exception\HttpResponseException;
use think\Request;
use think\Response as ThinkResponse;
use Throwable;

class Handle extends BaseHandle
{
    private readonly ExceptionMapper $mapper;

    public function __construct(
        App $app,
        private readonly ResponseConfig $config,
        private readonly Response $response
    ) {
        parent::__construct($app);
        $this->mapper = new ExceptionMapper($config->exception->map, $config->codePolicy);
    }

    /**
     * @param Request $request
     */
    #[\Override]
    public function render($request, Throwable $e): ThinkResponse
    {
        if ($e instanceof HttpResponseException) {
            $response = $e->getResponse();

            return $response instanceof ThinkResponse ? $response : parent::render($request, $e);
        }

        if (!$this->shouldReturnJson($request)) {
            return parent::render($request, $e);
        }

        return $this->renderJson($e);
    }

    protected function shouldReturnJson(Request $request): bool
    {
        return match ($this->config->exception->jsonMode) {
            ExceptionJsonMode::ALWAYS => true,
            ExceptionJsonMode::NEVER  => false,
            ExceptionJsonMode::NEGOTIATE => RequestNegotiation::wantsJson($request),
        };
    }

    protected function renderJson(Throwable $e): ThinkResponse
    {
        $context = $this->mapper->map($e, $this->debugEnabled());

        return $context->code->status === ResponseStatus::ERROR
            ? $this->response->error(
                $context->errors,
                $context->message,
                $context->code->value,
                $context->headers,
                $context->options
            )
            : $this->response->fail(
                $context->errors,
                $context->message,
                $context->code->value,
                $context->headers,
                $context->options
            );
    }

    protected function debugEnabled(): bool
    {
        return $this->config->exception->debug ?? $this->app->isDebug();
    }
}
