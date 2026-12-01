import { Check, Copy } from 'lucide-react';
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
import type { ActivationLink } from '@/types';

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
            <DialogTitle>Activation link for {link.name}</DialogTitle>
            <DialogDescription>
                Send this link to the user. It works once, expires on{' '}
                {new Date(link.expiresAt).toLocaleString()}, and cannot be shown
                again after you close this window.
            </DialogDescription>

            <div className="flex gap-2">
                <Input
                    ref={input}
                    value={link.url}
                    readOnly
                    aria-label="Activation link"
                    onFocus={(event) => event.target.select()}
                    data-test="activation-link-input"
                />
                <Button type="button" onClick={copyLink}>
                    {copiedText === link.url ? <Check /> : <Copy />}
                    {copiedText === link.url ? 'Copied' : 'Copy link'}
                </Button>
            </div>

            {copyFailed && (
                <p role="alert" className="text-sm text-muted-foreground">
                    Automatic copying is not available. The link is selected,
                    press Ctrl+C (or ⌘+C) to copy it.
                </p>
            )}

            {isLoopback && (
                <p role="alert" className="text-sm text-destructive">
                    This link only works on this computer. Open the application
                    through its network address or domain, then generate the
                    link again.
                </p>
            )}
        </>
    );
}
