import { Form } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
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

export default function DeleteUserDialog({
    user,
    onClose,
}: {
    user: ManagedUser | null;
    onClose: () => void;
}) {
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
                        <DialogTitle>Delete {user.name}?</DialogTitle>
                        <DialogDescription>
                            The account is removed permanently and cannot be
                            restored. To keep its records, for example when
                            someone leaves, deactivate it instead.
                        </DialogDescription>

                        <Form
                            {...UserController.destroy.form(user.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={onClose}
                        >
                            {({ processing }) => (
                                <DialogFooter className="gap-2">
                                    <DialogClose
                                        render={<Button variant="secondary" />}
                                    >
                                        Cancel
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />}
                                        Delete user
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
