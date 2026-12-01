import type { CellData, Column, RowData } from '@tanstack/react-table';
import { ArrowDown, ArrowUp, ChevronsUpDown, EyeOff } from 'lucide-react';
import type { DataTableFeatures } from '@/components/data-table/features';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const sortIcons = { asc: ArrowUp, desc: ArrowDown };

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

    if (!column.getCanSort()) {
        return <span>{title}</span>;
    }

    const sorted = column.getIsSorted();
    const SortIcon = sorted ? sortIcons[sorted] : ChevronsUpDown;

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
                {title}
                <SortIcon />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-auto">
                <DropdownMenuItem onClick={() => column.toggleSorting(false)}>
                    <ArrowUp />
                    Asc
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => column.toggleSorting(true)}>
                    <ArrowDown />
                    Desc
                </DropdownMenuItem>
                {column.getCanHide() && (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            onClick={() => column.toggleVisibility(false)}
                        >
                            <EyeOff />
                            Hide
                        </DropdownMenuItem>
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
