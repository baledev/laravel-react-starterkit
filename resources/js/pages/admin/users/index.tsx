import { Head, usePage } from '@inertiajs/react';
import { Link2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import ActivationLinkDialog from '@/components/activation-link-dialog';
import CreateUserSheet from '@/components/create-user-sheet';
import { DataTable } from '@/components/data-table/data-table';
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header';
import { DataTableRowActions } from '@/components/data-table/data-table-row-actions';
import { createDataTableColumnHelper } from '@/components/data-table/features';
import Heading from '@/components/heading';
import RegenerateLinkDialog from '@/components/regenerate-link-dialog';
import { Badge } from '@/components/ui/badge';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { index } from '@/routes/admin/users';
import type {
    ActivationLink,
    DataTableFilter,
    DataTableQuery,
    ManagedUser,
    Paginated,
} from '@/types';

type Props = {
    users: Paginated<ManagedUser>;
    query: DataTableQuery;
    roles: string[];
};

const statuses = {
    active: { label: 'Active', variant: 'default' },
    pending: { label: 'Pending', variant: 'secondary' },
    expired: { label: 'Link expired', variant: 'destructive' },
} as const;

const column = createDataTableColumnHelper<ManagedUser>();

function userColumns(
    currentUserId: number,
    onRegenerate: (user: ManagedUser) => void,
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
            header: 'Role',
            cell: ({ row }) => (
                <span className="capitalize">
                    {row.original.roles.join(', ') || '-'}
                </span>
            ),
            meta: { title: 'Role' },
        }),
        column.accessor('status', {
            header: 'Status',
            cell: ({ row }) => (
                <Badge variant={statuses[row.original.status].variant}>
                    {statuses[row.original.status].label}
                </Badge>
            ),
            meta: { title: 'Status' },
        }),
        column.display({
            id: 'actions',
            header: () => <span className="sr-only">Actions</span>,
            enableHiding: false,
            meta: { className: 'w-12' },
            cell: ({ row }) =>
                row.original.id !== currentUserId && (
                    <DataTableRowActions
                        label={`Actions for ${row.original.name}`}
                    >
                        <DropdownMenuItem
                            onClick={() => onRegenerate(row.original)}
                        >
                            <Link2 />
                            Regenerate link
                        </DropdownMenuItem>
                    </DataTableRowActions>
                ),
        }),
    ]);
}

export default function UsersIndex({ users, query, roles }: Props) {
    const { auth } = usePage().props;
    const [activationLink, setActivationLink] = useState<ActivationLink | null>(
        null,
    );
    const [userToRegenerate, setUserToRegenerate] =
        useState<ManagedUser | null>(null);

    const columns = useMemo(
        () => userColumns(auth.user.id, setUserToRegenerate),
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
            options: Object.entries(statuses).map(([value, { label }]) => ({
                value,
                label,
            })),
        },
    ];

    return (
        <>
            <Head title="Users" />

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
                    actions={
                        <CreateUserSheet
                            roles={roles}
                            onCreated={setActivationLink}
                        />
                    }
                />
            </div>

            <RegenerateLinkDialog
                user={userToRegenerate}
                onClose={() => setUserToRegenerate(null)}
                onGenerated={setActivationLink}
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
