<?php

declare(strict_types=1);

// 发布到 config/think_response.php 后的完整配置示例。
// 不发布配置时，包内 src/config.php 提供相同默认值。
return [
    'enum'          => [
        \app\enum\BizCode::class,
    ],
    'locale'        => 'enums',
    'code_policy'   => 'strict',
    'enum_output'   => 'value',
    'template_path' => '',

    'messages' => [
        200 => '操作成功',
        500 => '操作失败',
    ],

    'default_message' => [
        'success' => '操作成功',
        'error'   => '请求处理失败',
        'fail'    => '操作失败',
    ],

    'exception' => [
        // 默认 false，安装不接管宿主异常处理器；按需开启。
        'enable'    => false,
        // 接管策略：auto 仅在宿主未自定义处理器时接管；replace 始终接管；skip 完全不接管。
        'handler'   => 'auto',
        'json_mode' => 'negotiate',
        'debug'     => null,
        'map'       => [
            \think\exception\ValidateException::class => [
                'code'    => 422,
                'message' => '验证失败',
                'expose'  => false,
            ],
            \think\db\exception\ModelNotFoundException::class => [
                'code'    => 404,
                'message' => '数据不存在',
                'expose'  => false,
            ],
        ],
    ],
];
