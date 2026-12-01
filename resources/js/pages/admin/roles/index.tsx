import { Head, Link } from '@inertiajs/react';
import { IconPencil, IconPlus } from '@tabler/icons-react';
import { DataTable } from '@/components/data-table/data-table';
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header';
import { DataTableRowActions } from '@/components/data-table/data-table-row-actions';
import { createDataTableColumnHelper } from '@/components/data-table/features';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import i18n from '@/i18n';
import { create, edit, index } from '@/routes/admin/roles';
import type { DataTableQuery, ListedRole, Paginated } from '@/types';
import { useTranslation } from 'react-i18next';

type Props = {
    roles: Paginated<ListedRole>;
    query: DataTableQuery;
};

const column = createDataTableColumnHelper<ListedRole>();

const columns = column.columns([
    column.accessor('name', {
        header: ({ column }) => (
            <DataTableColumnHeader column={column} title="Name" />
        ),
        cell: ({ row }) => (
            <span className="capitalize">{row.original.name}</span>
        ),
        enableSorting: true,
        enableHiding: false,
    }),
    column.accessor('permissions', {
        header: () => i18n.t('Permissions'),
        cell: ({ row }) =>
            row.original.permissions.length > 0 ? (
                <div className="flex flex-wrap gap-1">
                    {row.original.permissions.map((permission) => (
                        <Badge key={permission} variant="secondary">
                            {permission}
                        </Badge>
                    ))}
                </div>
            ) : (
                '-'
            ),
        meta: { title: 'Permissions' },
    }),
    // The id is the column the server sorts by.
    column.accessor('usersCount', {
        id: 'users_count',
        header: ({ column }) => (
            <DataTableColumnHeader column={column} title="Users" />
        ),
        enableSorting: true,
        meta: { title: 'Users' },
    }),
    column.display({
        id: 'actions',
        header: () => <span className="sr-only">{i18n.t('Actions')}</span>,
        enableHiding: false,
        meta: { className: 'w-12' },
        cell: ({ row }) => (
            <DataTableRowActions
                label={i18n.t('Actions for {{name}}', {
                    name: row.original.name,
                })}
            >
                <DropdownMenuItem
                    render={<Link href={edit(row.original.id)} />}
                >
                    <IconPencil />
                    {i18n.t('Edit')}
                </DropdownMenuItem>
            </DataTableRowActions>
        ),
    }),
]);

export default function RolesIndex({ roles, query }: Props) {
    const { t } = useTranslation();
    return (
        <>
            <Head title={t('Roles')} />

            <div className="flex flex-col p-4">
                <Heading
                    title="Roles"
                    description="Manage roles and what their users may do"
                />

                <DataTable
                    columns={columns}
                    paginator={roles}
                    query={query}
                    searchPlaceholder="Search name..."
                    actions={
                        <Button
                            size="sm"
                            nativeButton={false}
                            render={<Link href={create()} />}
                        >
                            <IconPlus />
                            {t('Add role')}
                        </Button>
                    }
                />
            </div>
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Roles',
            href: index(),
        },
    ],
};
