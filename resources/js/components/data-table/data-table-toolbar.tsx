import type { ReactTable, RowData } from '@tanstack/react-table';
import { IconDownload, IconX } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { DataTableFacetedFilter } from '@/components/data-table/data-table-faceted-filter';
import { DataTableSearch } from '@/components/data-table/data-table-search';
import { DataTableViewOptions } from '@/components/data-table/data-table-view-options';
import type { DataTableFeatures } from '@/components/data-table/features';
import { Button } from '@/components/ui/button';
import type { DataTableControls } from '@/hooks/use-data-table-query';
import type { DataTableFilter, DataTableQuery } from '@/types';
import { useTranslation } from 'react-i18next';

/**
 * The export link: the table's search, filters and sorting, without paging, so
 * the file holds every row the table could show.
 */
function exportHref(baseUrl: string, query: DataTableQuery): string {
    const params = new URLSearchParams();

    if (query.search) {
        params.set('search', query.search);
    }

    params.set('sort', query.sort);
    params.set('direction', query.direction);

    Object.entries(query.filters).forEach(([key, values]) => {
        values.forEach((value) => params.append(`filters[${key}][]`, value));
    });

    return `${baseUrl}?${params.toString()}`;
}

export function DataTableToolbar<TData extends RowData>({
    table,
    controls,
    searchPlaceholder,
    filters = [],
    actions,
    exportUrl,
}: {
    table: ReactTable<DataTableFeatures, TData>;
    controls: DataTableControls;
    searchPlaceholder?: string;
    filters?: DataTableFilter[];
    actions?: ReactNode;
    exportUrl?: string;
}) {
    const { t } = useTranslation();
    const { query, setSearch, setFilter, reset } = controls;
    const isFiltered =
        query.search !== '' ||
        Object.values(query.filters).some((values) => values.length > 0);

    return (
        <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="flex flex-1 flex-wrap items-center gap-2">
                {searchPlaceholder && (
                    <DataTableSearch
                        value={query.search}
                        onChange={setSearch}
                        placeholder={searchPlaceholder}
                    />
                )}
                {filters.map((filter) => (
                    <DataTableFacetedFilter
                        key={filter.key}
                        title={filter.title}
                        options={filter.options}
                        selected={query.filters[filter.key] ?? []}
                        onChange={(values) => setFilter(filter.key, values)}
                    />
                ))}
                {isFiltered && (
                    <Button variant="ghost" size="sm" onClick={reset}>
                        {t('Reset')}
                        <IconX />
                    </Button>
                )}
            </div>
            <div className="flex items-center gap-2">
                {exportUrl && (
                    <Button
                        variant="outline"
                        size="sm"
                        render={
                            <a href={exportHref(exportUrl, query)} download />
                        }
                    >
                        <IconDownload />
                        {t('Export')}
                    </Button>
                )}
                <DataTableViewOptions table={table} />
                {actions}
            </div>
        </div>
    );
}
