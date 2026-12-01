import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ActivationLinkController from '@/actions/App/Http/Controllers/Admin/ActivationLinkController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ActivationLinkDialog from '@/components/activation-link-dialog';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/admin/users';
import type { ActivationLink } from '@/types';

type ManagedUser = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    status: 'active' | 'pending' | 'expired';
};

type Props = {
    users: {
        data: ManagedUser[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    roles: string[];
};

const statuses = {
    active: { label: 'Active', variant: 'default' },
    pending: { label: 'Pending', variant: 'secondary' },
    expired: { label: 'Link expired', variant: 'destructive' },
} as const;

export default function UsersIndex({ users, roles }: Props) {
    const { auth } = usePage().props;
    const [activationLink, setActivationLink] = useState<ActivationLink | null>(
        null,
    );

    return (
        <>
            <Head title="Users" />

            <div className="flex flex-col gap-8 p-4">
                <section>
                    <Heading
                        title="Users"
                        description="Register an account, then send its activation link to the user"
                    />

                    <Form
                        {...UserController.store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        onSuccess={(page) =>
                            setActivationLink(page.flash.activationLink ?? null)
                        }
                        className="grid items-start gap-4 md:grid-cols-[1fr_1fr_12rem_auto]"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="off"
                                        placeholder="Full name"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email address</Label>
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
                                    <Label htmlFor="role">Role</Label>
                                    <Select name="role" required>
                                        <SelectTrigger
                                            id="role"
                                            className="w-full capitalize"
                                        >
                                            <SelectValue placeholder="Select role" />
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

                                <Button
                                    type="submit"
                                    className="md:mt-5.5"
                                    disabled={processing}
                                    data-test="invite-user-button"
                                >
                                    {processing && <Spinner />}
                                    Generate link
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="space-y-4">
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th className="p-3 font-medium">Name</th>
                                    <th className="p-3 font-medium">Email</th>
                                    <th className="p-3 font-medium">Role</th>
                                    <th className="p-3 font-medium">Status</th>
                                    <th className="p-3">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {users.data.map((user) => (
                                    <tr key={user.id}>
                                        <td className="p-3">{user.name}</td>
                                        <td className="p-3">{user.email}</td>
                                        <td className="p-3 capitalize">
                                            {user.roles.join(', ') || '-'}
                                        </td>
                                        <td className="p-3">
                                            <Badge
                                                variant={
                                                    statuses[user.status]
                                                        .variant
                                                }
                                            >
                                                {statuses[user.status].label}
                                            </Badge>
                                        </td>
                                        <td className="p-3 text-right">
                                            {user.id !== auth.user.id && (
                                                <RegenerateLinkButton
                                                    user={user}
                                                    onGenerated={
                                                        setActivationLink
                                                    }
                                                />
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {(users.prev_page_url || users.next_page_url) && (
                        <nav className="flex justify-end gap-2">
                            {users.prev_page_url && (
                                <Button
                                    variant="outline"
                                    nativeButton={false}
                                    render={<Link href={users.prev_page_url} />}
                                >
                                    Previous
                                </Button>
                            )}
                            {users.next_page_url && (
                                <Button
                                    variant="outline"
                                    nativeButton={false}
                                    render={<Link href={users.next_page_url} />}
                                >
                                    Next
                                </Button>
                            )}
                        </nav>
                    )}
                </section>
            </div>

            <ActivationLinkDialog
                link={activationLink}
                onClose={() => setActivationLink(null)}
            />
        </>
    );
}

function RegenerateLinkButton({
    user,
    onGenerated,
}: {
    user: ManagedUser;
    onGenerated: (link: ActivationLink | null) => void;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger render={<Button variant="outline" size="sm" />}>
                Regenerate link
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Generate a new link for {user.name}?</DialogTitle>
                <DialogDescription>
                    {user.status === 'active'
                        ? 'This resets the account. The current password, sessions, two-factor settings and passkeys stop working until the user activates the account again.'
                        : 'Any link sent earlier stops working.'}
                </DialogDescription>

                <Form
                    {...ActivationLinkController.store.form(user.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={(page) => {
                        setOpen(false);
                        onGenerated(page.flash.activationLink ?? null);
                    }}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose
                                render={<Button variant="secondary" />}
                            >
                                Cancel
                            </DialogClose>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Generate link
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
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
