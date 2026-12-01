import { IconFileText, IconPaperclip, IconX } from '@tabler/icons-react';
import { useRef, useState } from 'react';
import AttachmentController from '@/actions/App/Http/Controllers/AttachmentController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { UploadedFile } from '@/types';
import { useTranslation } from 'react-i18next';

/** Laravel puts the CSRF token of the session in this cookie. */
function csrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function request(url: string, init: RequestInit): Promise<Response> {
    return fetch(url, {
        ...init,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
    });
}

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    return bytes < 1024 * 1024
        ? `${(bytes / 1024).toFixed(0)} KB`
        : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

/**
 * Uploads files to private storage as soon as they are chosen, and puts the
 * id of each one in a hidden `{name}[]` field. The form that holds this
 * component then sends the ids, and the server attaches the files to its
 * record (`AttachFiles`, with the rules of `AttachmentValidationRules`).
 *
 * Files are only readable through their `url`, which the server authorizes
 * against the record they belong to. Removing a file deletes it straight away.
 */
export default function FileUpload({
    name = 'attachments',
    initialFiles = [],
    max = 10,
    accept,
    error,
}: {
    /** The field the file ids are sent as. */
    name?: string;
    /** Files already attached to the record being edited. */
    initialFiles?: UploadedFile[];
    max?: number;
    /** The `accept` attribute of the file picker, such as ".pdf,.png". */
    accept?: string;
    /** The validation error of the form for this field. */
    error?: string;
}) {
    const { t } = useTranslation();
    const input = useRef<HTMLInputElement>(null);
    const [files, setFiles] = useState<UploadedFile[]>(initialFiles);
    const [uploading, setUploading] = useState(0);
    const [problem, setProblem] = useState<string | null>(null);

    // Files that were attached before are not sent again.
    const attachedIds = new Set(initialFiles.map((file) => file.id));

    async function upload(selected: FileList) {
        setProblem(null);

        for (const file of Array.from(selected).slice(
            0,
            Math.max(0, max - files.length),
        )) {
            const body = new FormData();

            body.append('file', file);
            setUploading((count) => count + 1);

            try {
                const response = await request(
                    AttachmentController.store().url,
                    { method: 'POST', body },
                );

                if (response.ok) {
                    const uploaded = (await response.json()) as UploadedFile;

                    setFiles((current) => [...current, uploaded]);
                } else if (response.status === 422) {
                    const { errors } = (await response.json()) as {
                        errors: Record<string, string[]>;
                    };

                    setProblem(errors.file?.[0] ?? t('Upload failed.'));
                } else {
                    setProblem(t('Upload failed.'));
                }
            } catch {
                setProblem(t('Upload failed.'));
            } finally {
                setUploading((count) => count - 1);
            }
        }

        if (input.current) {
            input.current.value = '';
        }
    }

    async function remove(file: UploadedFile) {
        setProblem(null);

        const response = await request(
            AttachmentController.destroy.url(file.id),
            { method: 'DELETE' },
        );

        if (response.ok) {
            setFiles((current) => current.filter(({ id }) => id !== file.id));
        } else {
            setProblem(t('The file could not be removed.'));
        }
    }

    return (
        <div className="grid gap-2">
            {files
                .filter((file) => !attachedIds.has(file.id))
                .map((file) => (
                    <input
                        key={file.id}
                        type="hidden"
                        name={`${name}[]`}
                        value={file.id}
                    />
                ))}

            {files.length > 0 && (
                <ul className="grid gap-1">
                    {files.map((file) => (
                        <li
                            key={file.id}
                            className="flex items-center gap-2 rounded-md border px-3 py-2 text-sm"
                        >
                            <IconFileText className="size-4 shrink-0 text-muted-foreground" />
                            <a
                                href={file.url}
                                className="min-w-0 flex-1 truncate hover:underline"
                            >
                                {file.name}
                            </a>
                            <span className="shrink-0 text-muted-foreground">
                                {formatSize(file.size)}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                aria-label={t('Remove {{name}}', {
                                    name: file.name,
                                })}
                                onClick={() => remove(file)}
                            >
                                <IconX />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}

            <div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={uploading > 0 || files.length >= max}
                    onClick={() => input.current?.click()}
                >
                    {uploading > 0 ? <Spinner /> : <IconPaperclip />}
                    {t('Attach files')}
                </Button>
                <input
                    ref={input}
                    type="file"
                    multiple
                    accept={accept}
                    className="sr-only"
                    tabIndex={-1}
                    onChange={(event) =>
                        event.target.files && upload(event.target.files)
                    }
                />
            </div>

            <InputError message={problem ?? error} />
        </div>
    );
}
