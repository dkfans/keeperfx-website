<?php

namespace App\Pagination;

class PaginatorBuilder
{
    /**
     * @param array<string, mixed> $query_params
     *
     * @return list<array{label: string, active: bool, disabled: bool, url: ?string}>
     */
    public static function build(
        int $page,
        int $total_pages,
        string $base_path,
        array $query_params = [],
    ): array {
        if ($total_pages <= 1) {
            return [];
        }

        $make_item = static fn (int $target_page): array => [
            'label'    => (string) $target_page,
            'active'   => $page === $target_page,
            'disabled' => false,
            'url'      => $base_path . '?' . \http_build_query($query_params + ['page' => $target_page]),
        ];

        $ellipsis = [
            'label'    => '...',
            'active'   => false,
            'disabled' => true,
            'url'      => null,
        ];

        if ($total_pages <= 5) {
            return \array_map($make_item, \range(1, $total_pages));
        }

        $pagination = [];

        if ($page >= 3) {
            $pagination[] = $make_item(1);
            if ($page > 3) {
                $pagination[] = $ellipsis;
            }
        }

        $window_start = \max(1, $page - 1);
        $window_end   = \min($total_pages - 1, $page === 1 ? 3 : $page + 1);

        for ($i = $window_start; $i <= $window_end; ++$i) {
            $pagination[] = $make_item($i);
        }

        if ($page < $total_pages - 2) {
            $pagination[] = $ellipsis;
        }

        $pagination[] = $make_item($total_pages);

        return $pagination;
    }
}
