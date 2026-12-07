<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use think\Paginator;
use Throwable;

final readonly class PaginationFormatter
{
    public function __construct(private DataNormalizer $normalizer)
    {
    }

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    public function format(Paginator $paginator): array
    {
        $lastPage = $this->lastPage($paginator);

        return [
            'data' => $this->normalizer->normalize($this->items($paginator)) ?? [],
            'meta'     => [
                'pagination' => [
                    'count'        => $this->count($paginator),
                    'per_page'     => $this->listRows($paginator),
                    'current_page' => $this->currentPage($paginator),
                    'last_page'    => $lastPage,
                    'total'        => $this->total($paginator),
                    'total_pages'  => $lastPage,
                    'has_more'     => $this->hasMore($paginator),
                    'links'        => $this->links($paginator),
                ],
            ],
        ];
    }

    /**
     * 分页数据。
     *
     * 自定义分页器可能返回非数组内容，此时降级为空数组，避免整个响应失败。
     *
     * @param Paginator<mixed> $paginator
     * @return array<int, mixed>
     */
    private function items(Paginator $paginator): array
    {
        try {
            $items = $paginator->items();
        } catch (Throwable) {
            return [];
        }

        return is_array($items) ? $items : [];
    }

    /**
     * 当前页条数。
     *
     * @param Paginator<mixed> $paginator
     */
    private function count(Paginator $paginator): int
    {
        try {
            return $paginator->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * 每页数量。
     *
     * @param Paginator<mixed> $paginator
     */
    private function listRows(Paginator $paginator): int
    {
        try {
            return $paginator->listRows();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * 当前页码。
     *
     * @param Paginator<mixed> $paginator
     */
    private function currentPage(Paginator $paginator): int
    {
        try {
            return $paginator->currentPage();
        } catch (Throwable) {
            return 1;
        }
    }

    /**
     * 末页页码。
     *
     * 自定义分页器可能未实现 lastPage()，或者在简洁模式下直接抛异常
     * （topthink/think-orm v3 / v4 的 simple 模式），此时以 null 降级。
     *
     * @param Paginator<mixed> $paginator
     */
    private function lastPage(Paginator $paginator): ?int
    {
        try {
            return $paginator->lastPage();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * 数据总数。
     *
     * 自定义分页器可能未实现 total()，此时以 null 降级，避免整个响应失败。
     *
     * @param Paginator<mixed> $paginator
     */
    private function total(Paginator $paginator): ?int
    {
        try {
            return $paginator->total();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * 分页器是否还有下一页。
     *
     * 老版本分页器（think-orm v3）没有 hasMore()，此时按页码比较推导；
     * 两者都不可用时降级为 false，不影响主体数据。
     *
     * @param Paginator<mixed> $paginator
     */
    private function hasMore(Paginator $paginator): bool
    {
        try {
            return $paginator->hasMore();
        } catch (Throwable) {
            $lastPage = $this->lastPage($paginator);

            if ($lastPage === null) {
                return false;
            }

            return $this->currentPage($paginator) < $lastPage;
        }
    }

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    private function links(Paginator $paginator): array
    {
        $current  = $this->currentPage($paginator);
        $previous = null;
        $next     = null;

        try {
            $urls = $paginator->getUrlRange(max(1, $current - 1), $current + 1);

            if ($current > 1) {
                $previous = $urls[$current - 1] ?? null;
            }

            if ($this->hasMore($paginator)) {
                $next = $urls[$current + 1] ?? null;
            }
        } catch (Throwable) {
            // getUrlRange() 依赖分页器实现；不可用时降级为不提供链接，不影响主体数据。
        }

        return [
            'previous' => $previous,
            'next'     => $next,
        ];
    }
}
