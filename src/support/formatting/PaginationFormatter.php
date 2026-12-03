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
        $lastPage = $paginator->lastPage();
        $items    = $paginator->items();
        if (!is_array($items)) {
            $items = [];
        }

        return [
            'data' => $this->normalizer->normalize($items) ?? [],
            'meta'     => [
                'pagination' => [
                    'count'        => $paginator->count(),
                    'per_page'     => $paginator->listRows(),
                    'current_page' => $paginator->currentPage(),
                    'last_page'    => $lastPage,
                    'total'        => $this->total($paginator),
                    'total_pages'  => $lastPage,
                    'has_more'     => $paginator->hasMore(),
                    'links'        => $this->links($paginator),
                ],
            ],
        ];
    }

    /** @param Paginator<mixed> $paginator */
    private function total(Paginator $paginator): ?int
    {
        try {
            return $paginator->total();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    private function links(Paginator $paginator): array
    {
        $current  = $paginator->currentPage();
        $previous = null;
        $next     = null;

        try {
            $urls = $paginator->getUrlRange(max(1, $current - 1), $current + 1);

            if ($current > 1) {
                $previous = $urls[$current - 1] ?? null;
            }

            if ($paginator->hasMore()) {
                $next = $urls[$current + 1] ?? null;
            }
        } catch (Throwable) {
        }

        return [
            'previous' => $previous,
            'next'     => $next,
        ];
    }
}
