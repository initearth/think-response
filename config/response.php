<?php

return [
    /*
    |--------------------------------------------------------------------------
    | 失败响应的 HTTP 状态码策略
    |--------------------------------------------------------------------------
    | false：严格模式，取业务码的前三位作为 HTTP 状态码，例如 500102 => 500、404 => 404
    | 200  ：所有失败响应都返回 HTTP 200，业务状态由 status 和 code 字段体现
    | 500  ：所有失败响应都返回 HTTP 500
    */
    'error_code' => false,

    /*
    |--------------------------------------------------------------------------
    | 业务码枚举与语言包
    |--------------------------------------------------------------------------
    | enum       ：业务码枚举类或枚举类数组，需为 BackedEnum，按顺序查找消息
    |             例如 App\Enums\ResponseCode::class 或 [App\Enums\ResponseCode::class, JwtErrorCode::class]
    | locale     ：语言包分组名，键名由 think-enum 的 EnumTranslationKey 统一构造
    | strict_code：非法业务码是否直接抛出 InvalidArgumentException
    | enum_output：data/error 中枚举实例的输出策略，默认 value
    |              value：输出 backing value
    |              description：输出描述文案
    |              label_value：输出 ['label' => 描述, 'value' => backing value]
    */
    'enum'        => null,
    'locale'      => 'enums',
    'strict_code' => false,
    'enum_output' => 'value',

    /*
    |--------------------------------------------------------------------------
    | 响应字段
    |--------------------------------------------------------------------------
    | show  ：是否输出该字段
    | alias ：输出时使用的字段名，支持点路径
    |
    | 例如把 message 改为 msg：
    | 'message' => ['show' => true, 'alias' => 'msg']
    |
    | 例如把分页的内层 data 改为 list：
    | 'data.data' => ['show' => true, 'alias' => 'data.list']
    |
    | 注意：修改顶层字段的 alias 时，嵌套字段的点路径也要同步修改。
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
    |--------------------------------------------------------------------------
    | 业务码对应的消息
    |--------------------------------------------------------------------------
    | 键为业务码或 HTTP 状态码，未指定 message 时按以下优先级读取：
    | 1. 调用方法时显式传入的 message
    | 2. 语言包中的消息（见 locale 配置）
    | 3. 此处配置的消息
    | 4. 枚举实现的 DescribedEnum::responseDescription()
    | 5. 内置 HTTP 状态码描述或 default_message 兜底
    */
    'messages' => [
        200 => '操作成功',
        500 => '操作失败',
    ],

    /*
    |--------------------------------------------------------------------------
    | 默认消息
    |--------------------------------------------------------------------------
    | 业务码和 HTTP 状态码都找不到对应消息时使用
    */
    'default_message' => [
        'success' => '操作成功',
        'fail'    => '操作失败',
    ],

    /*
    |--------------------------------------------------------------------------
    | 异常响应
    |--------------------------------------------------------------------------
    | enable   ：是否启用内置异常处理（仅当应用未自定义异常处理器时生效）
    | override ：是否强制替换应用自定义的 think\exception\Handle 绑定
    | always   ：是否所有请求都返回 JSON 异常响应
    |            false 时仅对期望 JSON 的请求生效（Accept 含 json、AJAX 或 JSON 请求体）
    | debug    ：是否在响应中显示异常原始消息，null 表示跟随 app.debug
    | debug_detail：debug 生效时是否在 error 中附带异常类、文件、行号与调用栈（不含参数）
    | map      ：异常类 => [code, message, expose, error, headers, options]
    |            本节点是异常配置的唯一来源，响应服务与异常处理器共用同一份解析结果
    |            code    ：业务码（int 或 BackedEnum），前三位同时决定 HTTP 状态码
    |            message ：对外显示的消息
    |            expose  ：是否用异常自身消息覆盖 message（默认 false）
    |            error   ：覆盖 error 字段
    |            headers ：附加响应头
    |            options ：传递给 ThinkResponse::options()
    | map_merge：true 时与内置映射合并；false 时 map 完全替换内置映射，可用于删除默认规则
    */
    'exception' => [
        'enable'       => true,
        'override'     => false,
        'always'       => false,
        'debug'        => null,
        'debug_detail' => false,
        'map_merge'    => true,
        'map'          => [
            \think\exception\ValidateException::class         => [
                'code'    => 422,
                'message' => '验证失败',
                'expose'  => true,
            ],
            \think\db\exception\ModelNotFoundException::class => [
                'code'    => 404,
                'message' => '数据不存在',
                'expose'  => false,
            ],
            \think\db\exception\DataNotFoundException::class  => [
                'code'    => 404,
                'message' => '数据不存在',
                'expose'  => false,
            ],
        ],
    ],
];
