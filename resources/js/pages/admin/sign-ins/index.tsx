import { Head } from '@inertiajs/react';
import { DataTable } from '@/components/data-table/data-table';
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header';
import { createDataTableColumnHelper } from '@/components/data-table/features';
import { DateTime } from '@/components/date-time';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import i18n from '@/i18n';
import { index } from '@/routes/admin/sign-ins';
import type {
    DataTableFilter,
    DataTableFilterOption,
    DataTableQuery,
    SignInEntry,
    SimplePaginated,
} from '@/types';
import { useTranslation } from 'react-i18next';

type Props = {
    signIns: SimplePaginated<SignInEntry>;
    query: DataTableQuery;
    methods: DataTableFilterOption[];
};

const column = createDataTableColumnHelper<SignInEntry>();

const columns = column.columns([
    column.accessor('createdAt', {
        // The name the server sorts by.
        id: 'created_at',
        header: ({ column }) => (
            <DataTableColumnHeader column={column} title="Time" />
        ),
        cell: ({ row }) => <DateTime value={row.original.createdAt} />,
        enableSorting: true,
        enableHiding: false,
    }),
    column.accessor('email', {
        header: () => i18n.t('Email'),
        cell: ({ row }) =>
            row.original.email ?? (
                <span className="text-muted-foreground">
                    {i18n.t('Unknown')}
                </span>
            ),
        enableHiding: false,
    }),
    column.accessor('successful', {
        header: () => i18n.t('Result'),
        cell: ({ row }) => (
            <Badge
                variant={row.original.successful ? 'secondary' : 'destructive'}
            >
                {row.original.successful
                    ? i18n.t('Successful')
                    : i18n.t('Failed')}
            </Badge>
        ),
        meta: { title: 'Result' },
    }),
    column.accessor('method', {
        header: () => i18n.t('Method'),
        meta: { title: 'Method' },
    }),
    column.accessor('ipAddress', {
        header: () => i18n.t('IP address'),
        cell: ({ row }) => row.original.ipAddress ?? '-',
        meta: { title: 'IP address' },
    }),
    column.accessor('userAgent', {
        header: () => i18n.t('Browser'),
        cell: ({ row }) => (
            <div
                className="max-w-xs truncate"
                title={row.original.userAgent ?? undefined}
            >
                {row.original.userAgent ?? '-'}
            </div>
        ),
        meta: { title: 'Browser' },
    }),
]);

const resultFilter: DataTableFilter = {
    key: 'result',
    title: 'Result',
    options: [
        { value: 'successful', label: 'Successful' },
        { value: 'failed', label: 'Failed' },
    ],
};

export default function SignInsIndex({ signIns, query, methods }: Props) {
    const { t } = useTranslation();
    return (
        <>
            <Head title={t('Sign-ins')} />

            <div className="flex flex-col p-4">
                <Heading
                    title="Sign-ins"
                    description="Successful and failed attempts to sign in"
                />

                <DataTable
                    columns={columns}
                    paginator={signIns}
                    query={query}
                    searchPlaceholder="Search email or IP address..."
                    filters={[
                        resultFilter,
                        { key: 'method', title: 'Method', options: methods },
                    ]}
                />
            </div>
        </>
    );
}

SignInsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Sign-ins',
            href: index(),
        },
    ],
};
