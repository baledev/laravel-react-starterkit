import { router, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { DataTableQuery } from '@/types';

type QueryState = DataTableQuery & { page: number };

export type DataTableControls = ReturnType<typeof useDataTableQuery>;

function buildUrl(currentUrl: string, query: QueryState): string {
    const url = new URL(currentUrl, window.location.origin);
    const params = url.searchParams;

    // Parameters the table does not own are left untouched.
    [...params.keys()]
        .filter((key) => key === 'search' || key.startsWith('filters['))
        .forEach((key) => params.delete(key));

    if (query.search) {
        params.set('search', query.search);
    }

    params.set('sort', query.sort);
    params.set('direction', query.direction);
    params.set('per_page', String(query.perPage));
    params.set('page', String(query.page));

    Object.entries(query.filters).forEach(([key, values]) => {
        values.forEach((value) => params.append(`filters[${key}][]`, value));
    });

    return `${url.pathname}${url.search}`;
}

/**
 * Keep a server-side table in sync with the query string. `query` reflects the
 * latest request straight away, so quick successive changes build on each other
 * instead of on a response that has not arrived yet.
 */
export function useDataTableQuery(
    serverQuery: DataTableQuery,
    currentPage: number,
) {
    const { url } = usePage();
    const [pending, setPending] = useState<QueryState | null>(null);
    const latest = useRef<QueryState | null>(null);
    const query = pending ?? { ...serverQuery, page: currentPage };

    const visit = (
        change: (current: QueryState) => Partial<QueryState>,
    ): void => {
        const current = latest.current ?? query;
        // Any change other than paging starts again from the first page.
        const next = { ...current, page: 1, ...change(current) };

        latest.current = next;
        setPending(next);

        router.get(
            buildUrl(url, next),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => {
                    if (latest.current === next) {
                        latest.current = null;
                        setPending(null);
                    }
                },
            },
        );
    };

    return {
        query,
        isLoading: pending !== null,
        setPage: (page: number) => visit(() => ({ page })),
        setPerPage: (perPage: number) => visit(() => ({ perPage })),
        setSearch: (search: string) => visit(() => ({ search })),
        setSort: (sort: string, direction: DataTableQuery['direction']) =>
            visit(() => ({ sort, direction })),
        setFilter: (key: string, values: string[]) =>
            visit((current) => ({
                filters: { ...current.filters, [key]: values },
            })),
        reset: () => visit(() => ({ search: '', filters: {} })),
    };
}
