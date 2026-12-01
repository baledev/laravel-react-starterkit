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
import { useTranslation } from 'react-i18next';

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
    const { t } = useTranslation();
    return (
        <>
            <Head title={t('Activate account')} />

            {account === null ? (
                <div className="space-y-4 text-center text-sm">
                    <p role="alert">
                        {t(
                            'This activation link is invalid or has expired. Ask your administrator for a new one.',
                        )}
                    </p>
                    <TextLink href={login()}>{t('Go to log in')}</TextLink>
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
                                    {t('Email for {{name}}', {
                                        name: account.name,
                                    })}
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
                                <Label htmlFor="password">
                                    {t('Password')}
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    className="mt-1 block w-full"
                                    required
                                    autoFocus
                                    placeholder={t('Password')}
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    {t('Confirm password')}
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    className="mt-1 block w-full"
                                    required
                                    placeholder={t('Confirm password')}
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
                                {t('Activate account')}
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
