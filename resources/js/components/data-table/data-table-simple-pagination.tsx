import { IconChevronLeft, IconChevronRight } from '@tabler/icons-react';
import { DataTablePageSize } from '@/components/data-table/data-table-page-size';
import { Button } from '@/components/ui/button';
import type { DataTableControls } from '@/hooks/use-data-table-query';
import type { SimplePaginated } from '@/types';
import { useTranslation } from 'react-i18next';

/** Previous and next only, for results from Laravel's `simplePaginate()`. */
export function DataTableSimplePagination({
    paginator,
    controls,
    selectedCount = 0,
}: {
    paginator: SimplePaginated<unknown>;
    controls: DataTableControls;
    selectedCount?: number;
}) {
    const { t } = useTranslation();
    const { query, setPage, setPerPage } = controls;
    const page = paginator.current_page;

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                {selectedCount > 0
                    ? t('{{count}} row(s) selected.', { count: selectedCount })
                    : t('Page {{page}}', { page })}
            </p>
            <div className="flex flex-wrap items-center gap-4 lg:gap-8">
                <DataTablePageSize
                    value={query.perPage}
                    options={query.perPageOptions}
                    onChange={setPerPage}
                />
                <nav
                    aria-label={t('Pagination')}
                    className="flex items-center gap-2"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={paginator.prev_page_url === null}
                        onClick={() => setPage(page - 1)}
                    >
                        <IconChevronLeft />
                        {t('Previous')}
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={paginator.next_page_url === null}
                        onClick={() => setPage(page + 1)}
                    >
                        {t('Next')}
                        <IconChevronRight />
                    </Button>
                </nav>
            </div>
        </div>
    );
}
