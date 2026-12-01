import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/activation';

type Props = {
    token: string;
    account: { name: string; email: string } | null;
    passwordRules: string;
};

export default function ActivateAccount({
    token,
    account,
    passwordRules,
}: Props) {
    return (
        <>
            <Head title="Activate account" />

            {account === null ? (
                <div className="space-y-4 text-center text-sm">
                    <p role="alert">
                        This activation link is invalid or has expired. Ask your
                        administrator for a new one.
                    </p>
                    <TextLink href={login()}>Go to log in</TextLink>
                </div>
            ) : (
                <Form
                    {...store.form(token)}
                    resetOnSuccess={['password', 'password_confirmation']}
                >
                    {({ processing, errors }) => (
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    Email for {account.name}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="username"
                                    value={account.email}
                                    className="mt-1 block w-full"
                                    readOnly
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    className="mt-1 block w-full"
                                    required
                                    autoFocus
                                    placeholder="Password"
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    className="mt-1 block w-full"
                                    required
                                    placeholder="Confirm password"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                disabled={processing}
                                data-test="activate-account-button"
                            >
                                {processing && <Spinner />}
                                Activate account
                            </Button>
                        </div>
                    )}
                </Form>
            )}
        </>
    );
}

ActivateAccount.layout = {
    title: 'Activate your account',
    description: 'Create a password to finish setting up your account',
};
