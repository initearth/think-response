<?php

declare(strict_types=1);

/*
 * 调试配置示例：复制到应用的 config/response.php。
 * 生产环境请把 exception.always / debug / debug_detail 关掉，并按需要调整 strict_code。
 */
return [
    /*
     * false：严格模式，失败响应按业务码前三位返回 HTTP 状态
     * 200 ：所有失败响应返回 HTTP 200
     * 500 ：所有失败响应返回 HTTP 500
     */
    'error_code' => false,

    /*
     * 业务码枚举：按顺序查找消息，首个命中的生效
     */
    'enum'        => [\app\enums\ResponseCode::class],
    'locale'      => 'enums',

    /*
     * 调试严格码：非法业务码或意图不匹配的码会抛 InvalidArgumentException
     * 改成 false 可观察降级到 200 / 500 的行为
     */
    'strict_code' => true,

    /*
     * 字段显示与别名；修改顶层 alias 时，嵌套点路径也要同步修改
     */
    'fields' => [
        'status'    => ['show' => true, 'alias' => 'status'],
        'code'      => ['show' => true, 'alias' => 'code'],
        'message'   => ['show' => true, 'alias' => 'message'],
        'data'      => ['show' => true, 'alias' => 'data'],
        'error'     => ['show' => true, 'alias' => 'error'],
        'data.data' => ['show' => true, 'alias' => 'data.data'],
        'data.meta' => ['show' => true, 'alias' => 'data.meta'],
    ],

    /*
     * 消息优先级：显式 message > 语言包 > 此处配置 > 枚举描述 > 内置描述 > 兜底
     * 这里用 404001 演示「配置消息」优先级
     */
    'messages' => [
        200     => '操作成功',
        500     => '操作失败',
        404001  => '配置消息：数据不存在',
    ],

    'default_message' => [
        'success' => '操作成功',
        'fail'    => '操作失败',
    ],

    /*
     * 异常响应调试开关
     * always       ：非 JSON 请求也返回 JSON
     * debug        ：暴露异常原始消息
     * debug_detail ：error 中附带异常类、文件、行号和调用栈（不含参数）
     */
    'exception' => [
        'enable'       => true,
        'override'     => false,
        'always'       => true,
        'debug'        => true,
        'debug_detail' => true,
        'map_merge'    => true,
        'map'          => [
            \think\exception\ValidateException::class => [
                'code'    => 422,
                'message' => '验证失败',
                'expose'  => true,
            ],
            \app\exception\BusinessException::class => [
                'code'    => 500001,
                'message' => '业务处理失败',
                'expose'  => false,
            ],
        ],
    ],
];
