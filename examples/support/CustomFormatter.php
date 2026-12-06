<?php

declare(strict_types=1);

namespace app\support;

use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\value\Code;
use think\Paginator;

/**
 * 自定义 Formatter 示例：在五字段结构外附加 request_id。
 *
 * 在应用服务中绑定：
 * $this->app->bind(Formatter::class, \app\support\CustomFormatter::class);
 */
final class CustomFormatter implements Formatter
{
    public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array
    {
        return [
            'status'     => $code->status->value,
            'code'       => $code->value,
            'message'    => $message,
            'data'       => $data ?? [],
            'error'      => $errors ?? [],
            'request_id' => request()->header('X-Request-Id', ''),
        ];
    }

    /** @param Paginator<mixed> $paginator */
    public function paginate(Paginator $paginator): array
    {
        return [
            'data' => $paginator->items(),
            'meta' => [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page'    => $paginator->lastPage(),
                    'per_page'     => $paginator->listRows(),
                    'total'        => $paginator->total(),
                ],
            ],
        ];
    }
}
