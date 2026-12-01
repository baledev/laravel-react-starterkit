<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The query string of an index page table. Unusable values fall back to the
 * defaults instead of failing validation, so an old or edited link still opens.
 *
 * Authorization is left to the route middleware.
 */
abstract class DataTableRequest extends FormRequest
{
    /** @var list<int> */
    protected const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    protected const DEFAULT_PER_PAGE = 25;

    /**
     * Get the columns the table may be sorted by. The first one is the default.
     *
     * @return non-empty-list<string>
     */
    abstract protected function sortableColumns(): array;

    /**
     * Get the allowed values of each filter.
     *
     * @return array<string, list<string>>
     */
    protected function filterOptions(): array
    {
        return [];
    }

    /**
     * Get the sort direction used when the query string has none.
     *
     * @return 'asc'|'desc'
     */
    protected function defaultDirection(): string
    {
        return 'asc';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Get the search term.
     */
    public function search(): string
    {
        $search = $this->query('search');

        return is_string($search) ? Str::substr(trim($search), 0, 100) : '';
    }

    /**
     * Get the search term as a "like" pattern, with its wildcards escaped.
     */
    public function searchPattern(): string
    {
        return '%'.addcslashes($this->search(), '%_\\').'%';
    }

    /**
     * Get the column to sort by.
     */
    public function sortColumn(): string
    {
        $columns = $this->sortableColumns();
        $sort = $this->query('sort');

        return is_string($sort) && in_array($sort, $columns, true) ? $sort : $columns[0];
    }

    /**
     * Get the sort direction.
     *
     * @return 'asc'|'desc'
     */
    public function sortDirection(): string
    {
        return match ($this->query('direction')) {
            'asc' => 'asc',
            'desc' => 'desc',
            default => $this->defaultDirection(),
        };
    }

    /**
     * Get the number of rows per page.
     */
    public function perPage(): int
    {
        $perPage = $this->integer('per_page');

        return in_array($perPage, static::PER_PAGE_OPTIONS, true) ? $perPage : static::DEFAULT_PER_PAGE;
    }

    /**
     * Get the selected values of a filter.
     *
     * @return list<string>
     */
    public function selected(string $filter): array
    {
        $values = $this->query('filters');
        $values = is_array($values) ? ($values[$filter] ?? []) : [];

        return array_values(array_intersect(
            $this->filterOptions()[$filter] ?? [],
            array_filter((array) $values, 'is_string'),
        ));
    }

    /**
     * Get the applied table state, sent to the page as its `query` prop.
     *
     * @return array{search: string, sort: string, direction: 'asc'|'desc', perPage: int, perPageOptions: list<int>, filters: array<string, list<string>>}
     */
    public function tableState(): array
    {
        $filters = [];

        foreach (array_keys($this->filterOptions()) as $filter) {
            $filters[$filter] = $this->selected($filter);
        }

        return [
            'search' => $this->search(),
            'sort' => $this->sortColumn(),
            'direction' => $this->sortDirection(),
            'perPage' => $this->perPage(),
            'perPageOptions' => static::PER_PAGE_OPTIONS,
            'filters' => $filters,
        ];
    }
}
