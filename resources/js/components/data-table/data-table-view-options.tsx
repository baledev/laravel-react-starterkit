import type { ReactTable, RowData } from '@tanstack/react-table';
import { IconAdjustmentsHorizontal } from '@tabler/icons-react';
import type { DataTableFeatures } from '@/components/data-table/features';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from 'react-i18next';

/** The "View" menu that shows and hides columns. */
export function DataTableViewOptions<TData extends RowData>({
    table,
}: {
    table: ReactTable<DataTableFeatures, TData>;
}) {
    const { t } = useTranslation();
    const columns = table
        .getAllLeafColumns()
        .filter((column) => column.getCanHide());

    if (columns.length === 0) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={<Button variant="outline" size="sm" />}
            >
                <IconAdjustmentsHorizontal />
                {t('View')}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-44">
                <DropdownMenuGroup>
                    <DropdownMenuLabel>{t('Toggle columns')}</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    {columns.map((column) => (
                        <DropdownMenuCheckboxItem
                            key={column.id}
                            className="capitalize"
                            checked={column.getIsVisible()}
                            onCheckedChange={(checked) =>
                                column.toggleVisibility(checked)
                            }
                        >
                            {column.columnDef.meta?.title
                                ? t(column.columnDef.meta.title)
                                : column.id}
                        </DropdownMenuCheckboxItem>
                    ))}
                </DropdownMenuGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
