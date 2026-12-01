import { Head } from '@inertiajs/react';
import { DataTable } from '@/components/data-table/data-table';
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header';
import { createDataTableColumnHelper } from '@/components/data-table/features';
import Heading from '@/components/heading';
import { index } from '@/routes/admin/audit-log';
import type {
    AuditLogEntry,
    DataTableFilterOption,
    DataTableQuery,
    SimplePaginated,
} from '@/types';

type Props = {
    logs: SimplePaginated<AuditLogEntry>;
    query: DataTableQuery;
    events: DataTableFilterOption[];
};

const column = createDataTableColumnHelper<AuditLogEntry>();

const columns = column.columns([
    column.accessor('createdAt', {
        // The name the server sorts by.
        id: 'created_at',
        header: ({ column }) => (
            <DataTableColumnHeader column={column} title="Time" />
        ),
        cell: ({ row }) => new Date(row.original.createdAt).toLocaleString(),
        enableSorting: true,
        enableHiding: false,
    }),
    column.accessor('actor', {
        header: 'Actor',
        cell: ({ row }) => {
            const { actor } = row.original;

            if (!actor) {
                return <span className="text-muted-foreground">System</span>;
            }

            return (
                <div>
                    <div>{actor.name}</div>
                    <div className="text-muted-foreground">{actor.email}</div>
                </div>
            );
        },
        meta: { title: 'Actor' },
    }),
    column.accessor('event', {
        header: 'Event',
        enableHiding: false,
    }),
    column.accessor('subject', {
        header: 'Affected record',
        cell: ({ row }) => (
            <div>
                <div>{row.original.subject.label}</div>
                <div className="text-muted-foreground capitalize">
                    {row.original.subject.type}
                </div>
            </div>
        ),
        meta: { title: 'Affected record' },
    }),
    column.accessor('changes', {
        header: 'Changes',
        cell: ({ row }) =>
            row.original.changes.map((change) => (
                <div
                    key={change.field}
                    className="max-w-md break-words whitespace-normal"
                >
                    <span className="capitalize">{change.field}</span>:{' '}
                    <span className="text-muted-foreground">
                        {change.old || 'none'}
                    </span>
                    {' → '}
                    {change.new || 'none'}
                </div>
            )),
        meta: { title: 'Changes' },
    }),
    column.accessor('ipAddress', {
        header: 'IP address',
        cell: ({ row }) => row.original.ipAddress ?? '-',
        meta: { title: 'IP address' },
    }),
]);

export default function AuditLogIndex({ logs, query, events }: Props) {
    return (
        <>
            <Head title="Audit log" />

            <div className="flex flex-col p-4">
                <Heading
                    title="Audit log"
                    description="Changes to accounts, roles and permissions"
                />

                <DataTable
                    columns={columns}
                    paginator={logs}
                    query={query}
                    searchPlaceholder="Search actor or record..."
                    filters={[
                        { key: 'event', title: 'Event', options: events },
                    ]}
                />
            </div>
        </>
    );
}

AuditLogIndex.layout = {
    breadcrumbs: [
        {
            title: 'Audit log',
            href: index(),
        },
    ],
};
