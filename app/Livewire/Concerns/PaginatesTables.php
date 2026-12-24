<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\WithPagination;

/**
 * The pages of a list: ten rows each. A page past the end, say after the last row on it was deleted, becomes the last
 * page that has rows.
 */
trait PaginatesTables
{
    use WithPagination;

    public const ROWS_PER_PAGE = 10;

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    protected function pageOf(Builder $query, string $pageName = 'page'): LengthAwarePaginator
    {
        $page = (clone $query)->paginate(self::ROWS_PER_PAGE, pageName: $pageName);

        if ($page->isEmpty() && $page->currentPage() > 1) {
            $this->setPage($page->lastPage(), $pageName);
            $page = $query->paginate(self::ROWS_PER_PAGE, pageName: $pageName);
        }

        return $page;
    }

    /**
     * The same for rows that are already in memory.
     *
     * @template TValue
     *
     * @param  Collection<int, TValue>  $items
     * @return LengthAwarePaginator<int, TValue>
     */
    protected function pageOfItems(Collection $items, string $pageName = 'page'): LengthAwarePaginator
    {
        $requested = Paginator::resolveCurrentPage($pageName);
        $current = min($requested, max(1, (int) ceil($items->count() / self::ROWS_PER_PAGE)));

        if ($current !== $requested) {
            $this->setPage($current, $pageName);
        }

        return new LengthAwarePaginator(
            $items->forPage($current, self::ROWS_PER_PAGE)->values(),
            $items->count(),
            self::ROWS_PER_PAGE,
            $current,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => $pageName],
        );
    }
}
