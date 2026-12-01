import { usePage } from '@inertiajs/react';
import { useLayoutEffect } from 'react';
import { syncTranslations } from '@/i18n';

/**
 * Hands the translations shared by the server to react-i18next, before paint.
 */
export default function LocaleLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { locale, translations } = usePage().props;

    useLayoutEffect(() => {
        syncTranslations(locale, translations);
    }, [locale, translations]);

    return children;
}
