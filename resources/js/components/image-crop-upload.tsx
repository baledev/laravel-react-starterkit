import { router, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { ChangeEvent, ReactNode } from 'react';
import Cropper from 'react-easy-crop';
import { useTranslation } from 'react-i18next';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cropImage } from '@/lib/crop-image';
import type { CropArea, CropOptions } from '@/lib/crop-image';

const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_BYTES = 2 * 1024 * 1024;

type Props = {
    /** Shows the current image, such as an avatar or a logo. */
    preview: ReactNode;
    /** Whether an image is set, which enables the remove button. */
    hasImage: boolean;
    uploadUrl: string;
    removeUrl: string;
    /** Name of the file field the server expects. */
    field: string;
    cropShape: 'round' | 'rect';
    output?: CropOptions;
    changeLabel: string;
    removeLabel: string;
    cropTitle: string;
    testId: string;
};

export function ImageCropUpload({
    preview,
    hasImage,
    uploadUrl,
    removeUrl,
    field,
    cropShape,
    output,
    changeLabel,
    removeLabel,
    cropTitle,
    testId,
}: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const { t } = useTranslation();
    const inputRef = useRef<HTMLInputElement>(null);

    const [source, setSource] = useState<string | null>(null);
    const [original, setOriginal] = useState<File | null>(null);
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
        setOriginal(null);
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
        setOriginal(file);
        setSource(URL.createObjectURL(file));
    }

    function upload(file: File) {
        setProcessing(true);

        router.post(
            uploadUrl,
            { [field]: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: close,
                onFinish: () => setProcessing(false),
            },
        );
    }

    async function save() {
        if (!source || !area) {
            return;
        }

        setProcessing(true);

        try {
            upload(await cropImage(source, area, output));
        } catch {
            setProcessing(false);
            setFileError(t('Choose a JPG, PNG or WebP image up to 2 MB.'));
        }
    }

    function remove() {
        router.delete(removeUrl, { preserveScroll: true });
    }

    return (
        <div className="space-y-2">
            <div className="flex items-center gap-4">
                {preview}

                <div className="space-y-2">
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => inputRef.current?.click()}
                            data-test={`change-${testId}-button`}
                        >
                            {t(changeLabel)}
                        </Button>

                        {hasImage && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={remove}
                                data-test={`remove-${testId}-button`}
                            >
                                {t(removeLabel)}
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

            <InputError message={fileError ?? errors[field]} />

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
                        <DialogTitle>{t(cropTitle)}</DialogTitle>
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
                                cropShape={cropShape}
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
                            variant="outline"
                            disabled={processing || !original}
                            onClick={() => original && upload(original)}
                            data-test={`original-${testId}-button`}
                        >
                            {t('Use original')}
                        </Button>
                        <Button
                            type="button"
                            disabled={processing || !area}
                            onClick={save}
                            data-test={`save-${testId}-button`}
                        >
                            {t('Crop and save')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
