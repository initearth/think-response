<?php

declare(strict_types=1);

namespace app\controller;

use app\enum\BizCode;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use think\response\View as ViewResponse;

final class UserController
{
    public function __construct(private Response $response)
    {
    }

    public function index(): JsonResponse
    {
        return $this->response->success(
            ['id' => 1, 'name' => 'Alice'],
            '',
            BizCode::LOGIN_SUCCESS
        );
    }

    public function show(): JsonResponse
    {
        return $this->response->error(
            ['token' => ['登录状态已失效']],
            '',
            BizCode::INVALID_TOKEN
        );
    }

    public function notice(): ViewResponse
    {
        return $this->response->jumpError('系统升级中，请稍后再试。', '', 0);
    }
}
