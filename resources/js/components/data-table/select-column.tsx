import type { DisplayColumnDef, RowData } from '@tanstack/react-table';
import type { DataTableFeatures } from '@/components/data-table/features';
import { Checkbox } from '@/components/ui/checkbox';
import i18n from '@/i18n';

/** The row selection checkboxes. Use it as the first column. */
export function selectColumn<TData extends RowData>(): DisplayColumnDef<
    DataTableFeatures,
    TData
> {
    return {
        id: 'select',
        enableHiding: false,
        meta: { className: 'w-10' },
        header: ({ table }) => (
            <Checkbox
                aria-label={i18n.t('Select all rows on this page')}
                checked={table.getIsAllPageRowsSelected()}
                indeterminate={
                    table.getIsSomePageRowsSelected() &&
                    !table.getIsAllPageRowsSelected()
                }
                onCheckedChange={(checked) =>
                    table.toggleAllPageRowsSelected(checked)
                }
            />
        ),
        cell: ({ row }) => (
            <Checkbox
                aria-label={i18n.t('Select row')}
                checked={row.getIsSelected()}
                disabled={!row.getCanSelect()}
                onCheckedChange={(checked) => row.toggleSelected(checked)}
            />
        ),
    };
}
