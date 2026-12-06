---
description: 用 ThinkPHP 8.1 项目演示业务码、语言包、控制器与路由的最小组合。
---

# 快速开始

下面用 ThinkPHP 8.1 项目结构演示：选择业务码、配置语言包、注入响应服务。

## 1. 选择业务码

### 直接使用内置业务码

`Initearth\ThinkResponse\enums\ResponseCode` 已内置常用基础业务码与中文文案，无需建文件即可使用：

```php
use Initearth\ThinkResponse\enums\ResponseCode;

$this->response->success($data, '', ResponseCode::SUCCESS);
$this->response->error($errors, '', ResponseCode::TOKEN_EXPIRED);
$this->response->fail(null, '', ResponseCode::SERVER_ERROR);
```

完整码值见 [业务码 · 内置业务码](./codes.md#内置业务码)。

### 自定义业务码

需要项目专属码值时，自建 `int` backed enum。建议与内置枚举区分命名（如 `BizCode`），避免与 `Initearth\ThinkResponse\enums\ResponseCode` 同名混淆。

`app/enum/BizCode.php`：

```php
<?php

declare(strict_types=1);

namespace app\enum;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

enum BizCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LOGIN_SUCCESS = 200101;
    case INVALID_TOKEN = 401005;
    case ORDER_MISSING = 404002;
    case SERVER_BUSY   = 503001;

    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'LOGIN_SUCCESS' => '登录成功',
            'INVALID_TOKEN' => '登录已过期',
            'ORDER_MISSING' => '订单不存在',
            'SERVER_BUSY'   => '服务繁忙',
        ] : [];
    }
}
```

下面以 `BizCode` 为例继续。

## 2. 配置语言包

`lang/zh-cn/enums.php`：

```php
<?php

declare(strict_types=1);

use app\enum\BizCode;

return [
    BizCode::class => [
        'LOGIN_SUCCESS' => '登录成功',
        'INVALID_TOKEN' => '登录已过期',
    ],
];
```

完整类名优先，短类名 `BizCode` 也可作为兜底键。

## 3. 注册业务码

发布配置后，在 `config/think_response.php` 中注册枚举：

```php
'enum' => [
    \app\enum\BizCode::class,
],
```

## 4. 控制器注入

`app/controller/UserController.php`：

```php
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
            ['id' => 1],
            '',
            BizCode::LOGIN_SUCCESS
        );
    }

    public function show()
    {
        return $this->response->error(
            ['token' => ['已过期']],
            '',
            BizCode::INVALID_TOKEN
        );
    }
}
```

`route/app.php`：

```php
<?php

use think\facade\Route;

Route::get('users', 'UserController/index');
Route::get('users/show', 'UserController/show');
```

访问 `/users` 将得到类似输出：

```json
{
  "status": "success",
  "code": 200101,
  "message": "登录成功",
  "data": { "id": 1 },
  "error": {}
}
```

::: tip 切换语言
ThinkPHP 的 `?lang=en`、请求头、Cookie 等语言侦测机制继续有效，无需额外配置。
:::

## 完整示例

仓库中的 [examples/](https://github.com/initearth/think-response/tree/main/examples) 目录包含上述文件及自定义异常、自定义格式化、模板与队列场景示例。
