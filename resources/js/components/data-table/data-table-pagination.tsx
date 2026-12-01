import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from 'lucide-react';
import { DataTablePageSize } from '@/components/data-table/data-table-page-size';
import { Button } from '@/components/ui/button';
import type { DataTableControls } from '@/hooks/use-data-table-query';
import type { Paginated } from '@/types';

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
    const { query, setPage, setPerPage } = controls;
    const { current_page: page, last_page: lastPage, total } = paginator;

    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">
                {selectedCount > 0
                    ? `${selectedCount} row(s) selected.`
                    : `Showing ${paginator.from ?? 0} to ${paginator.to ?? 0} of ${total} row(s).`}
            </p>
            <div className="flex flex-wrap items-center gap-4 lg:gap-8">
                <DataTablePageSize
                    value={query.perPage}
                    options={query.perPageOptions}
                    onChange={setPerPage}
                />
                <p className="text-sm font-medium">
                    Page {page} of {lastPage}
                </p>
                <nav
                    aria-label="Pagination"
                    className="flex items-center gap-2"
                >
                    <Button
                        variant="outline"
                        size="icon"
                        className="hidden lg:inline-flex"
                        disabled={page <= 1}
                        onClick={() => setPage(1)}
                    >
                        <span className="sr-only">Go to first page</span>
                        <ChevronsLeft />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        disabled={page <= 1}
                        // A page past the end goes back to the last real one.
                        onClick={() => setPage(Math.min(page - 1, lastPage))}
                    >
                        <span className="sr-only">Go to previous page</span>
                        <ChevronLeft />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        disabled={page >= lastPage}
                        onClick={() => setPage(page + 1)}
                    >
                        <span className="sr-only">Go to next page</span>
                        <ChevronRight />
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        className="hidden lg:inline-flex"
                        disabled={page >= lastPage}
                        onClick={() => setPage(lastPage)}
                    >
                        <span className="sr-only">Go to last page</span>
                        <ChevronsRight />
                    </Button>
                </nav>
            </div>
        </div>
    );
}
