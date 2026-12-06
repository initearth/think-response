<?php

declare(strict_types=1);

use app\enum\ResponseCode;

return [
    ResponseCode::class => [
        'LOGIN_SUCCESS' => 'Login successful',
        'INVALID_TOKEN' => 'Token expired',
        'ORDER_MISSING' => 'Order not found',
        'SERVER_BUSY'   => 'Server busy',
    ],
];
