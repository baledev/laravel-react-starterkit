import { Head, usePage } from '@inertiajs/react';
import {
    IconLink,
    IconPencil,
    IconTrash,
    IconUserCheck,
    IconUserX,
} from '@tabler/icons-react';
import { useMemo, useState } from 'react';
import ActivationLinkDialog from '@/components/activation-link-dialog';
import CreateUserSheet from '@/components/create-user-sheet';
import { DataTable } from '@/components/data-table/data-table';
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header';
import { DataTableRowActions } from '@/components/data-table/data-table-row-actions';
import { createDataTableColumnHelper } from '@/components/data-table/features';
import DeactivateUserDialog from '@/components/deactivate-user-dialog';
import DeleteUserDialog from '@/components/delete-user-dialog';
import EditUserSheet from '@/components/edit-user-sheet';
import Heading from '@/components/heading';
import RegenerateLinkDialog from '@/components/regenerate-link-dialog';
import { Badge } from '@/components/ui/badge';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import ImportUsersSheet from '@/components/import-users-sheet';
import i18n from '@/i18n';
import { userStatuses } from '@/lib/user-statuses';
import { exportMethod, index } from '@/routes/admin/users';
import type {
    ActivationLink,
    DataTableFilter,
    DataTableQuery,
    ManagedUser,
    Paginated,
} from '@/types';
import { useTranslation } from 'react-i18next';

type Props = {
    users: Paginated<ManagedUser>;
    query: DataTableQuery;
    roles: string[];
};

const column = createDataTableColumnHelper<ManagedUser>();

type RowAction = 'edit' | 'regenerate' | 'deactivate' | 'delete';

function userColumns(
    currentUserId: number,
    onAction: (action: RowAction, user: ManagedUser) => void,
) {
    return column.columns([
        column.accessor('name', {
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Name" />
            ),
            enableSorting: true,
            enableHiding: false,
        }),
        column.accessor('email', {
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Email" />
            ),
            enableSorting: true,
            meta: { title: 'Email' },
        }),
        column.accessor('roles', {
            header: () => i18n.t('Role'),
            cell: ({ row }) => (
                <span className="capitalize">
                    {row.original.roles.join(', ') || '-'}
                </span>
            ),
            meta: { title: 'Role' },
        }),
        column.accessor('status', {
            header: () => i18n.t('Status'),
            cell: ({ row }) => (
                <Badge variant={userStatuses[row.original.status].variant}>
                    {i18n.t(userStatuses[row.original.status].label)}
                </Badge>
            ),
            meta: { title: 'Status' },
        }),
        column.display({
            id: 'actions',
            header: () => <span className="sr-only">{i18n.t('Actions')}</span>,
            enableHiding: false,
            meta: { className: 'w-12' },
            cell: ({ row }) =>
                row.original.id !== currentUserId && (
                    <DataTableRowActions
                        label={i18n.t('Actions for {{name}}', {
                            name: row.original.name,
                        })}
                    >
                        <DropdownMenuItem
                            onClick={() => onAction('edit', row.original)}
                        >
                            <IconPencil />
                            {i18n.t('Edit')}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            onClick={() => onAction('regenerate', row.original)}
                        >
                            {row.original.status === 'deactivated' ? (
                                <>
                                    <IconUserCheck />
                                    {i18n.t('Reactivate')}
                                </>
                            ) : (
                                <>
                                    <IconLink />
                                    {i18n.t('Regenerate link')}
                                </>
                            )}
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        {row.original.status !== 'deactivated' && (
                            <DropdownMenuItem
                                variant="destructive"
                                onClick={() =>
                                    onAction('deactivate', row.original)
                                }
                            >
                                <IconUserX />
                                {i18n.t('Deactivate')}
                            </DropdownMenuItem>
                        )}
                        <DropdownMenuItem
                            variant="destructive"
                            onClick={() => onAction('delete', row.original)}
                        >
                            <IconTrash />
                            {i18n.t('Delete')}
                        </DropdownMenuItem>
                    </DataTableRowActions>
                ),
        }),
    ]);
}

export default function UsersIndex({ users, query, roles }: Props) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const [activationLink, setActivationLink] = useState<ActivationLink | null>(
        null,
    );
    // The row action whose sheet or dialog is open.
    const [selected, setSelected] = useState<{
        action: RowAction;
        user: ManagedUser;
    } | null>(null);
    const userFor = (action: RowAction) =>
        selected?.action === action ? selected.user : null;
    const closeSelected = () => setSelected(null);

    const columns = useMemo(
        () =>
            userColumns(auth.user.id, (action, user) =>
                setSelected({ action, user }),
            ),
        [auth.user.id],
    );

    const filters: DataTableFilter[] = [
        {
            key: 'role',
            title: 'Role',
            options: roles.map((role) => ({
                value: role,
                label: role.charAt(0).toUpperCase() + role.slice(1),
            })),
        },
        {
            key: 'status',
            title: 'Status',
            options: Object.entries(userStatuses).map(([value, { label }]) => ({
                value,
                label,
            })),
        },
    ];

    return (
        <>
            <Head title={t('Users')} />

            <div className="flex flex-col p-4">
                <Heading
                    title="Users"
                    description="Manage accounts and their activation links"
                />

                <DataTable
                    columns={columns}
                    paginator={users}
                    query={query}
                    searchPlaceholder="Search name or email..."
                    filters={filters}
                    exportUrl={exportMethod().url}
                    actions={
                        <>
                            <ImportUsersSheet />
                            <CreateUserSheet
                                roles={roles}
                                onCreated={setActivationLink}
                            />
                        </>
                    }
                />
            </div>

            <EditUserSheet
                user={userFor('edit')}
                roles={roles}
                onClose={closeSelected}
            />

            <RegenerateLinkDialog
                user={userFor('regenerate')}
                onClose={closeSelected}
                onGenerated={setActivationLink}
            />

            <DeactivateUserDialog
                user={userFor('deactivate')}
                onClose={closeSelected}
            />

            <DeleteUserDialog
                user={userFor('delete')}
                onClose={closeSelected}
            />

            <ActivationLinkDialog
                link={activationLink}
                onClose={() => setActivationLink(null)}
            />
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: index(),
        },
    ],
};
