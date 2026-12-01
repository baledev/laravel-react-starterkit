import { Form, Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/admin/roles';
import type { ManagedRole, PermissionOption } from '@/types';
import { useTranslation } from 'react-i18next';

/** The fields of a role, shared by the create and edit pages. */
export default function RoleForm({
    action,
    role,
    permissions,
    submitLabel,
}: {
    action: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    role?: ManagedRole;
    permissions: PermissionOption[];
    submitLabel: string;
}) {
    const { t } = useTranslation();
    return (
        <Form {...action} className="max-w-xl space-y-8">
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('Name')}</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            maxLength={50}
                            autoComplete="off"
                            placeholder={t('Role name')}
                            defaultValue={role?.name}
                            readOnly={role?.isAdministrator}
                        />
                        {role?.isAdministrator && (
                            <p className="text-sm text-muted-foreground">
                                {t('The administrator role cannot be renamed.')}
                            </p>
                        )}
                        <InputError message={errors.name} />
                    </div>

                    <fieldset className="grid gap-4">
                        <legend className="mb-4 text-sm font-medium">
                            {t('Permissions')}
                        </legend>
                        {permissions.map((permission) => (
                            <div
                                key={permission.value}
                                className="flex items-start gap-3"
                            >
                                <Checkbox
                                    id={permission.value}
                                    name="permissions[]"
                                    value={permission.value}
                                    defaultChecked={
                                        permission.locked ||
                                        role?.permissions.includes(
                                            permission.value,
                                        )
                                    }
                                    disabled={permission.locked}
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor={permission.value}>
                                        {t(permission.label)}
                                    </Label>
                                    <p className="text-sm text-muted-foreground">
                                        {t(permission.description)}
                                        {permission.locked &&
                                            ` ${t('Administrators always have this permission.')}`}
                                    </p>
                                </div>
                            </div>
                        ))}
                        <InputError
                            message={
                                Object.entries(errors).find(([key]) =>
                                    key.startsWith('permissions'),
                                )?.[1]
                            }
                        />
                    </fieldset>

                    <div className="flex items-center gap-2">
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {t(submitLabel)}
                        </Button>
                        <Button
                            variant="outline"
                            nativeButton={false}
                            render={<Link href={index()} />}
                        >
                            {t('Cancel')}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
