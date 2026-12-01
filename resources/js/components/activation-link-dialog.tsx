import { IconCheck, IconCopy } from '@tabler/icons-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { useFormatter } from '@/hooks/use-formatter';
import type { ActivationLink } from '@/types';
import { useTranslation } from 'react-i18next';

const loopbackHosts = ['localhost', '127.0.0.1', '[::1]'];

export default function ActivationLinkDialog({
    link,
    onClose,
}: {
    link: ActivationLink | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={link !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent className="sm:max-w-lg">
                {link && <ActivationLinkDetails key={link.url} link={link} />}
            </DialogContent>
        </Dialog>
    );
}

function ActivationLinkDetails({ link }: { link: ActivationLink }) {
    const { t } = useTranslation();
    const { dateTime } = useFormatter();
    const input = useRef<HTMLInputElement>(null);
    const [copiedText, copy] = useClipboard();
    const [copyFailed, setCopyFailed] = useState(false);
    const isLoopback = loopbackHosts.includes(new URL(link.url).hostname);

    const copyLink = async () => {
        const copied = await copy(link.url);

        setCopyFailed(!copied);

        // Browsers block the Clipboard API on plain HTTP, so select the text
        // for the administrator to copy by hand.
        if (!copied) {
            input.current?.select();
        }
    };

    return (
        <>
            <DialogTitle>
                {t('Activation link for {{name}}', { name: link.name })}
            </DialogTitle>
            <DialogDescription>
                {t(
                    'Send this link to the user. It works once, expires on {{date}}, and cannot be shown again after you close this window.',
                    { date: dateTime(link.expiresAt) },
                )}
            </DialogDescription>

            <div className="flex gap-2">
                <Input
                    ref={input}
                    value={link.url}
                    readOnly
                    aria-label={t('Activation link')}
                    onFocus={(event) => event.target.select()}
                    data-test="activation-link-input"
                />
                <Button type="button" onClick={copyLink}>
                    {copiedText === link.url ? <IconCheck /> : <IconCopy />}
                    {copiedText === link.url ? t('Copied') : t('Copy link')}
                </Button>
            </div>

            {copyFailed && (
                <p role="alert" className="text-sm text-muted-foreground">
                    {t(
                        'Automatic copying is not available. The link is selected, press Ctrl+C (or ⌘+C) to copy it.',
                    )}
                </p>
            )}

            {isLoopback && (
                <p role="alert" className="text-sm text-destructive">
                    {t(
                        'This link only works on this computer. Open the application through its network address or domain, then generate the link again.',
                    )}
                </p>
            )}
        </>
    );
}
