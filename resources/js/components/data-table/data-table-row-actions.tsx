import { IconDots } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from 'react-i18next';

/**
 * The action menu of a row. Pass `DropdownMenuItem`s as children. The menu
 * unmounts when it closes, so dialogs and sheets opened by an item must be
 * rendered by the page.
 */
export function DataTableRowActions({
    label,
    children,
}: {
    label?: string;
    children: ReactNode;
}) {
    const { t } = useTranslation();
    return (
        <div className="flex justify-end">
            <DropdownMenu>
                <DropdownMenuTrigger
                    render={<Button variant="ghost" size="icon-sm" />}
                >
                    <IconDots />
                    <span className="sr-only">{label ?? t('Open menu')}</span>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-44">
                    {children}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
