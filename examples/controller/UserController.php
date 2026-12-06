<?php

declare(strict_types=1);

namespace app\controller;

use app\enum\BizCode;
use Initearth\ThinkResponse\Response;

final class UserController
{
    public function __construct(private Response $response)
    {
    }

    public function index()
    {
        return $this->response->success(
            ['id' => 1, 'name' => 'Alice'],
            '',
            BizCode::LOGIN_SUCCESS
        );
    }

    public function show()
    {
        return $this->response->error(
            ['token' => ['登录状态已失效']],
            '',
            BizCode::INVALID_TOKEN
        );
    }

    public function html()
    {
        return $this->response->html(
            '',
            ['title' => '服务通知', 'message' => '系统升级中，请稍后再试。'],
            503
        );
    }
}
