import { Form } from '@inertiajs/react';
import ActivationLinkController from '@/actions/App/Http/Controllers/Admin/ActivationLinkController';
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
import type { ActivationLink, ManagedUser } from '@/types';
import { useTranslation } from 'react-i18next';

const descriptions: Record<ManagedUser['status'], string> = {
    active: 'This resets the account. The current password, sessions, two-factor settings and passkeys stop working until the user activates the account again.',
    pending: 'Any link sent earlier stops working.',
    expired: 'Any link sent earlier stops working.',
    deactivated:
        'This generates a new activation link. The user can log in again after choosing a new password with it.',
};

export default function RegenerateLinkDialog({
    user,
    onClose,
    onGenerated,
}: {
    user: ManagedUser | null;
    onClose: () => void;
    onGenerated: (link: ActivationLink | null) => void;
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
                            {user.status === 'deactivated'
                                ? t('Reactivate {{name}}?', {
                                      name: user.name,
                                  })
                                : t('Generate a new link for {{name}}?', {
                                      name: user.name,
                                  })}
                        </DialogTitle>
                        <DialogDescription>
                            {t(descriptions[user.status])}
                        </DialogDescription>

                        <Form
                            {...ActivationLinkController.store.form(user.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={(page) => {
                                onClose();
                                onGenerated(page.flash.activationLink ?? null);
                            }}
                        >
                            {({ processing }) => (
                                <DialogFooter className="gap-2">
                                    <DialogClose
                                        render={<Button variant="secondary" />}
                                    >
                                        {t('Cancel')}
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        {t('Generate link')}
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
