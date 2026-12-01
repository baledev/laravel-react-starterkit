import { Head, Link, router } from '@inertiajs/react';
import { IconChecks, IconEye } from '@tabler/icons-react';
import { DataTable } from '@/components/data-table/data-table';
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header';
import { DataTableRowActions } from '@/components/data-table/data-table-row-actions';
import { createDataTableColumnHelper } from '@/components/data-table/features';
import { DateTime } from '@/components/date-time';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import i18n from '@/i18n';
import { index, readAll, update } from '@/routes/notifications';
import type { AppNotification, DataTableQuery, SimplePaginated } from '@/types';
import { useTranslation } from 'react-i18next';

type Props = {
    notifications: SimplePaginated<AppNotification>;
    query: DataTableQuery;
};

const column = createDataTableColumnHelper<AppNotification>();

const columns = column.columns([
    column.accessor('message', {
        header: () => i18n.t('Notification'),
        cell: ({ row }) => {
            const { message, params, url, isRead } = row.original;
            const text = i18n.t(message, params);

            return (
                <div className="flex items-center gap-2 whitespace-normal">
                    {!isRead && (
                        <Badge variant="default">{i18n.t('New')}</Badge>
                    )}
                    {url ? (
                        <Link
                            href={url}
                            className="hover:underline"
                            onClick={() => {
                                if (!isRead) {
                                    router.patch(
                                        update(row.original.id).url,
                                        {},
                                        { preserveState: true, async: true },
                                    );
                                }
                            }}
                        >
                            {text}
                        </Link>
                    ) : (
                        text
                    )}
                </div>
            );
        },
        enableHiding: false,
    }),
    column.accessor('createdAt', {
        // The name the server sorts by.
        id: 'created_at',
        header: ({ column }) => (
            <DataTableColumnHeader column={column} title="Time" />
        ),
        cell: ({ row }) => <DateTime value={row.original.createdAt} />,
        enableSorting: true,
        meta: { title: 'Time' },
    }),
    column.display({
        id: 'actions',
        header: () => <span className="sr-only">{i18n.t('Actions')}</span>,
        enableHiding: false,
        meta: { className: 'w-12' },
        cell: ({ row }) =>
            !row.original.isRead && (
                <DataTableRowActions label={i18n.t('Actions')}>
                    <DropdownMenuItem
                        onClick={() =>
                            router.patch(
                                update(row.original.id).url,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <IconEye />
                        {i18n.t('Mark as read')}
                    </DropdownMenuItem>
                </DataTableRowActions>
            ),
    }),
]);

export default function NotificationsIndex({ notifications, query }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Notifications')} />

            <div className="flex flex-col p-4">
                <Heading
                    title="Notifications"
                    description="What happened that needs your attention"
                />

                <DataTable
                    columns={columns}
                    paginator={notifications}
                    query={query}
                    emptyMessage="You have no notifications."
                    filters={[
                        {
                            key: 'status',
                            title: 'Status',
                            options: [
                                { value: 'unread', label: 'Unread' },
                                { value: 'read', label: 'Read' },
                            ],
                        },
                    ]}
                    actions={
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    readAll().url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <IconChecks />
                            {t('Mark all as read')}
                        </Button>
                    }
                />
            </div>
        </>
    );
}

NotificationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Notifications',
            href: index(),
        },
    ],
};
