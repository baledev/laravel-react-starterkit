import { Head } from '@inertiajs/react';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import Heading from '@/components/heading';
import RoleForm from '@/components/role-form';
import { create, index } from '@/routes/admin/roles';
import type { PermissionOption } from '@/types';
import { useTranslation } from 'react-i18next';

export default function CreateRole({
    permissions,
}: {
    permissions: PermissionOption[];
}) {
    const { t } = useTranslation();
    return (
        <>
            <Head title={t('Add role')} />

            <div className="flex flex-col p-4">
                <Heading
                    title="Add role"
                    description="Name the role and choose what its users may do"
                />

                <RoleForm
                    action={RoleController.store.form()}
                    permissions={permissions}
                    submitLabel="Create role"
                />
            </div>
        </>
    );
}

CreateRole.layout = {
    breadcrumbs: [
        {
            title: 'Roles',
            href: index(),
        },
        {
            title: 'Add role',
            href: create(),
        },
    ],
};
