<?php

declare(strict_types=1);

namespace app\controller;

use app\enums\ResponseCode;
use app\exception\BusinessException;
use Initearth\ThinkResponse\Facade\Response;
use InvalidArgumentException;
use think\Paginator;
use think\Response as ThinkResponse;

final class ResponseDemo
{
    public function success(): ThinkResponse
    {
        return Response::success(
            ['id' => 1, 'nickname' => 'admin'],
            '显式消息：获取成功',
            ResponseCode::Success
        );
    }

    public function created(): ThinkResponse
    {
        return Response::success(
            ['id' => 1],
            '',
            ResponseCode::Created,
            ['Location' => '/response-demo/1']
        );
    }

    public function noContent(): ThinkResponse
    {
        return Response::success([], '', ResponseCode::NoContent);
    }

    public function fail(): ThinkResponse
    {
        return Response::fail('', ResponseCode::NotFound, ['id' => 999]);
    }

    public function validation(): ThinkResponse
    {
        return Response::fail('', ResponseCode::ValidationFailed, [
            'email' => ['邮箱格式不正确'],
        ]);
    }

    public function enumMessage(): ThinkResponse
    {
        return Response::success(null, '', ResponseCode::Created);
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

        return Response::success($paginator, '', ResponseCode::Success);
    }

    public function exception(): ThinkResponse
    {
        throw new BusinessException(ResponseCode::BusinessError->value, '业务异常原始消息');
    }

    public function strict(): ThinkResponse
    {
        try {
            Response::success([], '', 999999);
        } catch (InvalidArgumentException $exception) {
            return Response::fail('非法业务码', ResponseCode::BusinessError, [
                'message' => $exception->getMessage(),
            ]);
        }

        return Response::success([], 'strict_code=false 时非法码会降级为 500', ResponseCode::Success);
    }
}
