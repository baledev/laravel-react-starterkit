import { functionalUpdate, useTable } from '@tanstack/react-table';
import type {
    ColumnVisibilityState,
    RowSelectionState,
    SortingState,
    Updater,
} from '@tanstack/react-table';
import { cn } from 'cn';
import { IconInbox, IconSearchOff } from '@tabler/icons-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { DataTablePagination } from '@/components/data-table/data-table-pagination';
import { DataTableSimplePagination } from '@/components/data-table/data-table-simple-pagination';
import { DataTableToolbar } from '@/components/data-table/data-table-toolbar';
import { dataTableFeatures } from '@/components/data-table/features';
import type { DataTableColumnDef } from '@/components/data-table/features';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useDataTableQuery } from '@/hooks/use-data-table-query';
import type {
    DataTableFilter,
    DataTableQuery,
    Paginated,
    SimplePaginated,
} from '@/types';
import { useTranslation } from 'react-i18next';

const ariaSort = { asc: 'ascending', desc: 'descending' } as const;

/**
 * The table of an index page. Searching, filtering, sorting and paging are done
 * by the server; see `App\Http\Requests\DataTableRequest`.
 */
export function DataTable<TData extends { id: number | string }>({
    columns,
    paginator,
    query: serverQuery,
    searchPlaceholder,
    filters,
    actions,
    exportUrl,
    bulkActions,
    emptyMessage = 'No results.',
}: {
    /** Keep the reference stable: define outside the component or memoize. */
    columns: DataTableColumnDef<TData>[];
    paginator: Paginated<TData> | SimplePaginated<TData>;
    query: DataTableQuery;
    /** The search box is shown only when this is given. */
    searchPlaceholder?: string;
    filters?: DataTableFilter[];
    /** Toolbar buttons, such as "Add". */
    actions?: ReactNode;
    /** Shows an Export button that downloads the rows of the current search, filters and sorting from this URL. */
    exportUrl?: string;
    /** Shown while rows are selected. Needs `selectColumn()`. */
    bulkActions?: (
        selectedIds: string[],
        clearSelection: () => void,
    ) => ReactNode;
    emptyMessage?: string;
}) {
    const { t } = useTranslation();
    const controls = useDataTableQuery(serverQuery, paginator.current_page);
    const { query } = controls;

    const [columnVisibility, setColumnVisibility] =
        useState<ColumnVisibilityState>({});
    const [rowSelection, setRowSelection] = useState<RowSelectionState>({});

    // A selection must not survive into a result set that may hide its rows.
    const resultSet = JSON.stringify([query.search, query.filters]);
    const [selectionResultSet, setSelectionResultSet] = useState(resultSet);

    if (resultSet !== selectionResultSet) {
        setSelectionResultSet(resultSet);
        setRowSelection({});
    }

    const sorting: SortingState = [
        { id: query.sort, desc: query.direction === 'desc' },
    ];

    const table = useTable({
        features: dataTableFeatures,
        columns,
        data: paginator.data,
        getRowId: (row: TData) => String(row.id),
        // Sorting is opt-in because the server has to allow each column.
        defaultColumn: { enableSorting: false },
        manualSorting: true,
        enableMultiSort: false,
        enableSortingRemoval: false,
        state: { sorting, columnVisibility, rowSelection },
        onSortingChange: (updater: Updater<SortingState>) => {
            const [next] = functionalUpdate(updater, sorting);

            if (next) {
                controls.setSort(next.id, next.desc ? 'desc' : 'asc');
            }
        },
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
    });

    const selectedIds = Object.keys(rowSelection).filter(
        (id) => rowSelection[id],
    );
    const rows = table.getRowModel().rows;
    // The server's query, since it is the one that produced these rows.
    const isNarrowed =
        serverQuery.search !== '' ||
        Object.values(serverQuery.filters).some((values) => values.length > 0);
    const Pagination =
        'total' in paginator ? (
            <DataTablePagination
                paginator={paginator}
                controls={controls}
                selectedCount={selectedIds.length}
            />
        ) : (
            <DataTableSimplePagination
                paginator={paginator}
                controls={controls}
                selectedCount={selectedIds.length}
            />
        );

    return (
        <div className="flex flex-col gap-4">
            <DataTableToolbar
                table={table}
                controls={controls}
                searchPlaceholder={searchPlaceholder}
                filters={filters}
                actions={actions}
                exportUrl={exportUrl}
            />

            {bulkActions && selectedIds.length > 0 && (
                <div className="flex flex-wrap items-center gap-2">
                    {bulkActions(selectedIds, () => setRowSelection({}))}
                </div>
            )}

            <div
                className="overflow-hidden rounded-lg border"
                aria-busy={controls.isLoading}
            >
                <Table>
                    <TableHeader>
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id}>
                                {headerGroup.headers.map((header) => {
                                    const sorted = header.column.getIsSorted();

                                    return (
                                        <TableHead
                                            key={header.id}
                                            colSpan={header.colSpan}
                                            aria-sort={
                                                sorted
                                                    ? ariaSort[sorted]
                                                    : undefined
                                            }
                                            className={
                                                header.column.columnDef.meta
                                                    ?.className
                                            }
                                        >
                                            {!header.isPlaceholder && (
                                                <table.FlexRender
                                                    header={header}
                                                />
                                            )}
                                        </TableHead>
                                    );
                                })}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody
                        className={cn(
                            'transition-opacity',
                            controls.isLoading && 'opacity-60',
                        )}
                    >
                        {rows.map((row) => (
                            <TableRow
                                key={row.id}
                                data-state={
                                    row.getIsSelected() ? 'selected' : undefined
                                }
                            >
                                {row.getVisibleCells().map((cell) => (
                                    <TableCell
                                        key={cell.id}
                                        className={
                                            cell.column.columnDef.meta
                                                ?.className
                                        }
                                    >
                                        <table.FlexRender cell={cell} />
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                        {rows.length === 0 && (
                            <TableRow className="hover:bg-transparent">
                                <TableCell
                                    colSpan={
                                        table.getVisibleLeafColumns().length
                                    }
                                    className="whitespace-normal"
                                >
                                    <Empty>
                                        <EmptyHeader>
                                            <EmptyMedia variant="icon">
                                                {isNarrowed ? (
                                                    <IconSearchOff />
                                                ) : (
                                                    <IconInbox />
                                                )}
                                            </EmptyMedia>
                                            <EmptyTitle>
                                                {t(emptyMessage)}
                                            </EmptyTitle>
                                            {isNarrowed && (
                                                <EmptyDescription>
                                                    {t(
                                                        'Try another search or change the filters.',
                                                    )}
                                                </EmptyDescription>
                                            )}
                                        </EmptyHeader>
                                    </Empty>
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            {Pagination}
        </div>
    );
}
