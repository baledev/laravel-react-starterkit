import {
    IconChevronLeft,
    IconChevronRight,
    IconChevronsLeft,
    IconChevronsRight,
} from '@tabler/icons-react';
import { DataTablePageSize } from '@/components/data-table/data-table-page-size';
import { Button } from '@/components/ui/button';
import type { DataTableControls } from '@/hooks/use-data-table-query';
import type { Paginated } from '@/types';
import { useTranslation } from 'react-i18next';

/** The full paginator, for results from Laravel's `paginate()`. */
export function DataTablePagination({
    paginator,
    controls,
    selectedCount = 0,
}: {
    paginator: Paginated<unknown>;
    controls: DataTableControls;
    selectedCount?: number;
}) {
    const { t } = useTranslation();
    const { query, setPage, setPerPage } = controls;
    const { current_page: page, last_page: lastPage, total } = paginator;

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                {selectedCount > 0
                    ? t('{{count}} row(s) selected.', { count: selectedCount })
                    : t('Showing {{from}} to {{to}} of {{total}} row(s).', {
                          from: paginator.from ?? 0,
                          to: paginator.to ?? 0,
                          total,
                      })}
            </p>
            <div className="flex flex-wrap items-center gap-4 lg:gap-8">
                <DataTablePageSize
                    value={query.perPage}
                    options={query.perPageOptions}
                    onChange={setPerPage}
                />
                <p className="text-sm font-medium">
                    {t('Page {{page}} of {{lastPage}}', { page, lastPage })}
                </p>
                <nav
                    aria-label={t('Pagination')}
                    className="flex items-center gap-2"
                >
                    <Button
                        variant="outline"
                        size="icon"
                        className="hidden lg:inline-flex"
                        disabled={page <= 1}
                        onClick={() => setPage(1)}
                    >
                        <span className="sr-only">{t('Go to first page')}</span>
                        <IconChevronsLeft />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        disabled={page <= 1}
                        // A page past the end goes back to the last real one.
                        onClick={() => setPage(Math.min(page - 1, lastPage))}
                    >
                        <span className="sr-only">
                            {t('Go to previous page')}
                        </span>
                        <IconChevronLeft />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        disabled={page >= lastPage}
                        onClick={() => setPage(page + 1)}
                    >
                        <span className="sr-only">{t('Go to next page')}</span>
                        <IconChevronRight />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        className="hidden lg:inline-flex"
                        disabled={page >= lastPage}
                        onClick={() => setPage(lastPage)}
                    >
                        <span className="sr-only">{t('Go to last page')}</span>
                        <IconChevronsRight />
                    </Button>
                </nav>
            </div>
        </div>
    );
}
