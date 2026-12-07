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
        // 同一分页器的页码/末页/hasMore 在 links() 与结果元数据中都会被用到，
        // 入口解析一次后向下传递，避免重复调用宿主分页器方法。
        $current  = $this->currentPage($paginator);
        $lastPage = $this->lastPage($paginator);
        $hasMore  = $this->hasMore($paginator, $current, $lastPage);

        return [
            'data' => $this->normalizer->normalize($this->items($paginator)) ?? [],
            'meta'     => [
                'pagination' => [
                    'count'        => $this->count($paginator),
                    'per_page'     => $this->listRows($paginator),
                    'current_page' => $current,
                    'last_page'    => $lastPage,
                    'total'        => $this->total($paginator),
                    'total_pages'  => $lastPage,
                    'has_more'     => $hasMore,
                    'links'        => $this->links($paginator, $current, $hasMore),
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
        $items = $this->safe(static fn (): mixed => $paginator->items(), []);

        return is_array($items) ? $items : [];
    }

    /**
     * 当前页条数。
     *
     * @param Paginator<mixed> $paginator
     */
    private function count(Paginator $paginator): int
    {
        return $this->safe(static fn (): int => $paginator->count(), 0);
    }

    /**
     * 每页数量。
     *
     * @param Paginator<mixed> $paginator
     */
    private function listRows(Paginator $paginator): int
    {
        return $this->safe(static fn (): int => $paginator->listRows(), 0);
    }

    /**
     * 当前页码。
     *
     * @param Paginator<mixed> $paginator
     */
    private function currentPage(Paginator $paginator): int
    {
        return $this->safe(static fn (): int => $paginator->currentPage(), 1);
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
        return $this->safe(static fn (): int => $paginator->lastPage(), null);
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
        return $this->safe(static fn (): int => $paginator->total(), null);
    }

    /**
     * 分页器是否还有下一页。
     *
     * 老版本分页器（think-orm v3）没有 hasMore()，此时按页码比较推导；
     * 两者都不可用时降级为 false，不影响主体数据。
     *
     * @param Paginator<mixed> $paginator
     */
    private function hasMore(Paginator $paginator, ?int $current = null, ?int $lastPage = null): bool
    {
        try {
            return $paginator->hasMore();
        } catch (Throwable) {
            $lastPage ??= $this->lastPage($paginator);

            if ($lastPage === null) {
                return false;
            }

            return ($current ?? $this->currentPage($paginator)) < $lastPage;
        }
    }

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    private function links(Paginator $paginator, ?int $current = null, ?bool $hasMore = null): array
    {
        $current ??= $this->currentPage($paginator);
        $hasMore ??= $this->hasMore($paginator, $current);
        $previous = null;
        $next     = null;

        try {
            $urls = $paginator->getUrlRange(max(1, $current - 1), $current + 1);

            if ($current > 1) {
                $previous = $urls[$current - 1] ?? null;
            }

            if ($hasMore) {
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

    /**
     * 调用分页器方法，异常时返回降级值。
     *
     * @template T
     * @template F
     * @param callable(): T $probe
     * @param F $fallback
     * @return T|F
     */
    private function safe(callable $probe, mixed $fallback): mixed
    {
        try {
            return $probe();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
