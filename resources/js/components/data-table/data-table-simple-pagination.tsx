import { ChevronLeft, ChevronRight } from 'lucide-react';
import { DataTablePageSize } from '@/components/data-table/data-table-page-size';
import { Button } from '@/components/ui/button';
import type { DataTableControls } from '@/hooks/use-data-table-query';
import type { SimplePaginated } from '@/types';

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
    const { query, setPage, setPerPage } = controls;
    const page = paginator.current_page;

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                {selectedCount > 0
                    ? `${selectedCount} row(s) selected.`
                    : `Page ${page}`}
            </p>
            <div className="flex flex-wrap items-center gap-4 lg:gap-8">
                <DataTablePageSize
                    value={query.perPage}
                    options={query.perPageOptions}
                    onChange={setPerPage}
                />
                <nav
                    aria-label="Pagination"
                    className="flex items-center gap-2"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={paginator.prev_page_url === null}
                        onClick={() => setPage(page - 1)}
                    >
                        <ChevronLeft />
                        Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={paginator.next_page_url === null}
                        onClick={() => setPage(page + 1)}
                    >
                        Next
                        <ChevronRight />
                    </Button>
                </nav>
            </div>
        </div>
    );
}
