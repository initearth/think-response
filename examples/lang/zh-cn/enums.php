<?php

declare(strict_types=1);

use app\enum\ResponseCode;

return [
    ResponseCode::class => [
        'LOGIN_SUCCESS' => '登录成功',
        'INVALID_TOKEN' => '登录已过期',
        'ORDER_MISSING' => '订单不存在',
        'SERVER_BUSY'   => '服务繁忙',
    ],
];
