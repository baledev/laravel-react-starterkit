import type { ComponentType } from 'react';

/** The JSON shape of Laravel's `simplePaginate()`. */
export type SimplePaginated<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

/** The JSON shape of Laravel's `paginate()`. */
export type Paginated<T> = SimplePaginated<T> & {
    last_page: number;
    total: number;
};

/** Mirrors `DataTableRequest::tableState()`. */
export type DataTableQuery = {
    search: string;
    sort: string;
    direction: 'asc' | 'desc';
    perPage: number;
    perPageOptions: number[];
    filters: Record<string, string[]>;
};

/** Mirrors the `importErrors` flash of `UserImportController`. */
export type ImportErrorReport = {
    /** Rows with problems, of which `rows` holds the first ones. */
    total: number;
    rows: { row: number; messages: string[] }[];
};

export type DataTableFilterOption = {
    value: string;
    label: string;
    icon?: ComponentType<{ className?: string }>;
    count?: number;
};

export type DataTableFilter = {
    /** The key under `filters[...]` in the query string. */
    key: string;
    title: string;
    options: DataTableFilterOption[];
};
