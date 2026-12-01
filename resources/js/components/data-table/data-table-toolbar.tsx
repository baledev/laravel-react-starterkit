import type { ReactTable, RowData } from '@tanstack/react-table';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import { DataTableFacetedFilter } from '@/components/data-table/data-table-faceted-filter';
import { DataTableSearch } from '@/components/data-table/data-table-search';
import { DataTableViewOptions } from '@/components/data-table/data-table-view-options';
import type { DataTableFeatures } from '@/components/data-table/features';
import { Button } from '@/components/ui/button';
import type { DataTableControls } from '@/hooks/use-data-table-query';
import type { DataTableFilter } from '@/types';
import { useTranslation } from 'react-i18next';

export function DataTableToolbar<TData extends RowData>({
    table,
    controls,
    searchPlaceholder,
    filters = [],
    actions,
}: {
    table: ReactTable<DataTableFeatures, TData>;
    controls: DataTableControls;
    searchPlaceholder?: string;
    filters?: DataTableFilter[];
    actions?: ReactNode;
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
                        <X />
                    </Button>
                )}
            </div>
            <div className="flex items-center gap-2">
                <DataTableViewOptions table={table} />
                {actions}
            </div>
        </div>
    );
}
