import { Form } from '@inertiajs/react';
import { IconPlus } from '@tabler/icons-react';
import { useState } from 'react';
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
    SheetTrigger,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import type { ActivationLink } from '@/types';
import { useTranslation } from 'react-i18next';

export default function CreateUserSheet({
    roles,
    onCreated,
}: {
    roles: string[];
    onCreated: (link: ActivationLink | null) => void;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger render={<Button size="sm" />}>
                <IconPlus />
                {t('Add user')}
            </SheetTrigger>
            <SheetContent>
                <SheetHeader>
                    <SheetTitle>{t('Add user')}</SheetTitle>
                    <SheetDescription>
                        {t(
                            'Register an account, then send its activation link to the user.',
                        )}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    {...UserController.store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={(page) => {
                        setOpen(false);
                        onCreated(page.flash.activationLink ?? null);
                    }}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid flex-1 auto-rows-min gap-6 overflow-y-auto px-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">{t('Name')}</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        placeholder={t('Full name')}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {t('Email address')}
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="off"
                                        placeholder="email@example.com"
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="role">{t('Role')}</Label>
                                    <Select name="role" required>
                                        <SelectTrigger
                                            id="role"
                                            className="w-full capitalize"
                                        >
                                            <SelectValue
                                                placeholder={t('Select role')}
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
                                    data-test="invite-user-button"
                                >
                                    {processing && <Spinner />}
                                    {t('Generate link')}
                                </Button>
                                <SheetClose
                                    render={<Button variant="outline" />}
                                >
                                    {t('Cancel')}
                                </SheetClose>
                            </SheetFooter>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
