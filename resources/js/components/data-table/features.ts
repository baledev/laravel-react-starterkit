import {
    columnVisibilityFeature,
    createColumnHelper,
    rowSelectionFeature,
    rowSortingFeature,
    tableFeatures,
} from '@tanstack/react-table';
import type { ColumnDef, RowData } from '@tanstack/react-table';

export type DataTableColumnMeta = {
    /** Label used by the "View" menu. Defaults to the column id. */
    title?: string;
    /** Applied to both the header and the body cells. */
    className?: string;
};

/**
 * Searching, filtering, sorting and paging happen on the server, so no
 * client-side row models are registered.
 */
export const dataTableFeatures = tableFeatures({
    columnVisibilityFeature,
    rowSelectionFeature,
    rowSortingFeature,
    columnMeta: {} as DataTableColumnMeta,
});

export type DataTableFeatures = typeof dataTableFeatures;

export type DataTableColumnDef<TData extends RowData> = ColumnDef<
    DataTableFeatures,
    TData,
    // oxlint-disable-next-line typescript/no-explicit-any -- each column has its own value type
    any
>;

export function createDataTableColumnHelper<TData extends RowData>() {
    return createColumnHelper<DataTableFeatures, TData>();
}
