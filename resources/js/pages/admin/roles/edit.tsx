import { Head } from '@inertiajs/react';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import Heading from '@/components/heading';
import RoleForm from '@/components/role-form';
import { edit, index } from '@/routes/admin/roles';
import type { ManagedRole, PermissionOption } from '@/types';
import { useTranslation } from 'react-i18next';

export default function EditRole({
    role,
    permissions,
}: {
    role: ManagedRole;
    permissions: PermissionOption[];
}) {
    const { t } = useTranslation();
    return (
        <>
            <Head title={t('Edit role')} />

            <div className="flex flex-col p-4">
                <Heading
                    title="Edit role"
                    description="Change the name and permissions of this role"
                />

                <RoleForm
                    key={role.id}
                    action={RoleController.update.form(role.id)}
                    role={role}
                    permissions={permissions}
                    submitLabel="Save changes"
                />
            </div>
        </>
    );
}

EditRole.layout = ({ role }: { role: ManagedRole }) => ({
    breadcrumbs: [
        {
            title: 'Roles',
            href: index(),
        },
        {
            title: 'Edit role',
            href: edit(role.id),
        },
    ],
});
