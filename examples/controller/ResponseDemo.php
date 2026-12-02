<?php

declare(strict_types=1);

namespace app\controller;

use app\enums\ResponseCode;
use app\exception\BusinessException;
use Initearth\ThinkResponse\Response;
use InvalidArgumentException;
use think\Paginator;
use think\Response as ThinkResponse;

final class ResponseDemo
{
    public function __construct(private readonly Response $response)
    {
    }

    public function success(): ThinkResponse
    {
        return $this->response->success(
            ['id' => 1, 'nickname' => 'admin'],
            '显式消息：获取成功',
            ResponseCode::Success
        );
    }

    public function created(): ThinkResponse
    {
        return $this->response->success(
            ['id' => 1],
            '',
            ResponseCode::Created,
            ['Location' => '/response-demo/1']
        );
    }

    public function noContent(): ThinkResponse
    {
        return $this->response->success([], '', ResponseCode::NoContent);
    }

    public function fail(): ThinkResponse
    {
        return $this->response->fail('', ResponseCode::NotFound, ['id' => 999]);
    }

    public function validation(): ThinkResponse
    {
        return $this->response->fail('', ResponseCode::ValidationFailed, [
            'email' => ['邮箱格式不正确'],
        ]);
    }

    public function enumMessage(): ThinkResponse
    {
        return $this->response->success(null, '', ResponseCode::Created);
    }

    public function paginate(): ThinkResponse
    {
        $paginator = new Paginator(
            [
                ['id' => 1, 'nickname' => 'admin'],
                ['id' => 2, 'nickname' => 'visitor'],
            ],
            2,
            1,
            5,
            false,
            ['path' => '/response-demo/paginate']
        );

        return $this->response->success($paginator, '', ResponseCode::Success);
    }

    public function exception(): ThinkResponse
    {
        throw new BusinessException(ResponseCode::BusinessError->value, '业务异常原始消息');
    }

    public function strict(): ThinkResponse
    {
        try {
            $this->response->success([], '', 999999);
        } catch (InvalidArgumentException $exception) {
            return $this->response->fail('非法业务码', ResponseCode::BusinessError, [
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->response->success([], 'strict_code=false 时非法码会降级为 500', ResponseCode::Success);
    }
}
