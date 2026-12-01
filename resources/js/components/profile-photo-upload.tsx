import { router, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { ChangeEvent } from 'react';
import Cropper from 'react-easy-crop';
import { useTranslation } from 'react-i18next';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useInitials } from '@/hooks/use-initials';
import { cropImage } from '@/lib/crop-image';
import type { CropArea } from '@/lib/crop-image';
import type { Auth } from '@/types';

const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_BYTES = 2 * 1024 * 1024;

export function ProfilePhotoUpload() {
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const { t } = useTranslation();
    const getInitials = useInitials();
    const inputRef = useRef<HTMLInputElement>(null);

    const [source, setSource] = useState<string | null>(null);
    const [crop, setCrop] = useState({ x: 0, y: 0 });
    const [zoom, setZoom] = useState(1);
    const [area, setArea] = useState<CropArea | null>(null);
    const [processing, setProcessing] = useState(false);
    const [fileError, setFileError] = useState<string | null>(null);

    function close() {
        if (source) {
            URL.revokeObjectURL(source);
        }

        setSource(null);
        setCrop({ x: 0, y: 0 });
        setZoom(1);
        setArea(null);
    }

    function choose(event: ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0];

        // Allow choosing the same file again after cancelling.
        event.target.value = '';

        if (!file) {
            return;
        }

        if (!ACCEPTED_TYPES.includes(file.type) || file.size > MAX_BYTES) {
            setFileError(t('Choose a JPG, PNG or WebP image up to 2 MB.'));

            return;
        }

        setFileError(null);
        setSource(URL.createObjectURL(file));
    }

    async function save() {
        if (!source || !area) {
            return;
        }

        setProcessing(true);

        try {
            const photo = await cropImage(source, area);

            router.post(
                ProfileController.updatePhoto.url(),
                { photo },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onSuccess: close,
                    onFinish: () => setProcessing(false),
                },
            );
        } catch {
            setProcessing(false);
            setFileError(t('Choose a JPG, PNG or WebP image up to 2 MB.'));
        }
    }

    function remove() {
        router.delete(ProfileController.destroyPhoto.url(), {
            preserveScroll: true,
        });
    }

    return (
        <div className="space-y-2">
            <div className="flex items-center gap-4">
                <Avatar className="size-20">
                    <AvatarImage src={auth.user.avatar} alt={auth.user.name} />
                    <AvatarFallback className="bg-neutral-200 text-xl text-black dark:bg-neutral-700 dark:text-white">
                        {getInitials(auth.user.name)}
                    </AvatarFallback>
                </Avatar>

                <div className="space-y-2">
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => inputRef.current?.click()}
                            data-test="change-photo-button"
                        >
                            {t('Change photo')}
                        </Button>

                        {auth.user.avatar && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={remove}
                                data-test="remove-photo-button"
                            >
                                {t('Remove photo')}
                            </Button>
                        )}
                    </div>

                    <p className="text-xs text-muted-foreground">
                        {t('JPG, PNG or WebP, up to 2 MB.')}
                    </p>
                </div>

                <input
                    ref={inputRef}
                    type="file"
                    accept={ACCEPTED_TYPES.join(',')}
                    className="hidden"
                    onChange={choose}
                />
            </div>

            <InputError message={fileError ?? errors.photo} />

            <Dialog
                open={source !== null}
                onOpenChange={(open) => {
                    if (!open && !processing) {
                        close();
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Crop photo')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'Drag to reposition and use the slider to zoom.',
                            )}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="relative h-72 overflow-hidden rounded-lg bg-muted">
                        {source && (
                            <Cropper
                                image={source}
                                crop={crop}
                                zoom={zoom}
                                aspect={1}
                                cropShape="round"
                                onCropChange={setCrop}
                                onZoomChange={setZoom}
                                onCropComplete={(_, pixels) => setArea(pixels)}
                            />
                        )}
                    </div>

                    <input
                        type="range"
                        min={1}
                        max={3}
                        step={0.05}
                        value={zoom}
                        onChange={(event) =>
                            setZoom(Number(event.target.value))
                        }
                        aria-label={t('Zoom')}
                        className="w-full accent-primary"
                    />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={processing}
                            onClick={close}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            type="button"
                            disabled={processing || !area}
                            onClick={save}
                            data-test="save-photo-button"
                        >
                            {t('Save')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
