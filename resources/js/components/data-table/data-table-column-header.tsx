import type { CellData, Column, RowData } from '@tanstack/react-table';
import {
    IconArrowDown,
    IconArrowUp,
    IconEyeOff,
    IconSelector,
} from '@tabler/icons-react';
import type { DataTableFeatures } from '@/components/data-table/features';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from 'react-i18next';

const sortIcons = { asc: IconArrowUp, desc: IconArrowDown };

/** A column title that opens the sort and hide menu. */
export function DataTableColumnHeader<
    TData extends RowData,
    TValue extends CellData,
>({
    column,
    title,
}: {
    column: Column<DataTableFeatures, TData, TValue>;
    title: string;
}) {
    // `column` keeps its identity while the state behind its methods changes,
    // which the React Compiler cannot see.
    'use no memo';

    const { t } = useTranslation();

    if (!column.getCanSort()) {
        return <span>{t(title)}</span>;
    }

    const sorted = column.getIsSorted();
    const SortIcon = sorted ? sortIcons[sorted] : IconSelector;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={
                    <Button
                        variant="ghost"
                        size="sm"
                        className="-ml-2.5 text-sm"
                    />
                }
            >
                {t(title)}
                <SortIcon />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-auto">
                <DropdownMenuItem onClick={() => column.toggleSorting(false)}>
                    <IconArrowUp />
                    {t('Asc')}
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => column.toggleSorting(true)}>
                    <IconArrowDown />
                    {t('Desc')}
                </DropdownMenuItem>
                {column.getCanHide() && (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            onClick={() => column.toggleVisibility(false)}
                        >
                            <IconEyeOff />
                            {t('Hide')}
                        </DropdownMenuItem>
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
