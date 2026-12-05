<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\exception;

use InvalidArgumentException;

/**
 * think-response 包内所有自定义异常的统一基类。
 *
 * 继承 InvalidArgumentException（其本身是 LogicException 的子类），
 * 使既有代码中按 InvalidArgumentException / LogicException 捕获的写法保持兼容。
 */
class ResponseException extends InvalidArgumentException
{
}
