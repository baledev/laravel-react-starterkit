import { Form } from '@inertiajs/react';
import DeactivationController from '@/actions/App/Http/Controllers/Admin/DeactivationController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { ManagedUser } from '@/types';
import { useTranslation } from 'react-i18next';

export default function DeactivateUserDialog({
    user,
    onClose,
}: {
    user: ManagedUser | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    return (
        <Dialog
            open={user !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent>
                {user && (
                    <>
                        <DialogTitle>
                            {t('Deactivate {{name}}?', { name: user.name })}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'The user is signed out and cannot log in. Their password, activation link, two-factor settings and passkeys stop working. You can reactivate the account later with a new activation link.',
                            )}
                        </DialogDescription>

                        <Form
                            {...DeactivationController.store.form(user.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={onClose}
                        >
                            {({ processing }) => (
                                <DialogFooter className="gap-2">
                                    <DialogClose
                                        render={<Button variant="secondary" />}
                                    >
                                        {t('Cancel')}
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />}
                                        {t('Deactivate')}
                                    </Button>
                                </DialogFooter>
                            )}
                        </Form>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
