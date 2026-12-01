import { Form } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import type { ManagedUser } from '@/types';
import { useTranslation } from 'react-i18next';

export default function EditUserSheet({
    user,
    roles,
    onClose,
}: {
    user: ManagedUser | null;
    roles: string[];
    onClose: () => void;
}) {
    const { t } = useTranslation();
    return (
        <Sheet
            open={user !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <SheetContent>
                {user && (
                    <>
                        <SheetHeader>
                            <SheetTitle>{t('Edit user')}</SheetTitle>
                            <SheetDescription>
                                {t(
                                    'Change the name, email address or role of this account.',
                                )}
                            </SheetDescription>
                        </SheetHeader>

                        <Form
                            key={user.id}
                            {...UserController.update.form(user.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={onClose}
                            className="flex min-h-0 flex-1 flex-col"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid flex-1 auto-rows-min gap-6 overflow-y-auto px-4">
                                        <div className="grid gap-2">
                                            <Label htmlFor="edit-name">
                                                {t('Name')}
                                            </Label>
                                            <Input
                                                id="edit-name"
                                                name="name"
                                                required
                                                autoComplete="off"
                                                defaultValue={user.name}
                                            />
                                            <InputError message={errors.name} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="edit-email">
                                                {t('Email address')}
                                            </Label>
                                            <Input
                                                id="edit-email"
                                                type="email"
                                                name="email"
                                                required
                                                autoComplete="off"
                                                defaultValue={user.email}
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="edit-role">
                                                {t('Role')}
                                            </Label>
                                            <Select
                                                name="role"
                                                required
                                                defaultValue={
                                                    user.roles[0] ?? null
                                                }
                                            >
                                                <SelectTrigger
                                                    id="edit-role"
                                                    className="w-full capitalize"
                                                >
                                                    <SelectValue
                                                        placeholder={t(
                                                            'Select role',
                                                        )}
                                                    />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {roles.map((role) => (
                                                        <SelectItem
                                                            key={role}
                                                            value={role}
                                                            className="capitalize"
                                                        >
                                                            {role}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <InputError message={errors.role} />
                                        </div>
                                    </div>

                                    <SheetFooter>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            {t('Save changes')}
                                        </Button>
                                        <SheetClose
                                            render={
                                                <Button variant="outline" />
                                            }
                                        >
                                            {t('Cancel')}
                                        </SheetClose>
                                    </SheetFooter>
                                </>
                            )}
                        </Form>
                    </>
                )}
            </SheetContent>
        </Sheet>
    );
}
