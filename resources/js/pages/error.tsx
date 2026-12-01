import { Head, Link, usePage } from '@inertiajs/react';
import { useLayoutEffect } from 'react';
import {
    IconBarrierBlock,
    IconFileUnknown,
    IconLock,
    IconServerOff,
} from '@tabler/icons-react';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { syncTranslations } from '@/i18n';
import { dashboard } from '@/routes';
import { useTranslation } from 'react-i18next';

const errors = {
    403: {
        icon: IconLock,
        title: 'Forbidden',
        description: 'You do not have permission to access this page.',
    },
    404: {
        icon: IconFileUnknown,
        title: 'Page not found',
        description: 'The page you are looking for does not exist.',
    },
    500: {
        icon: IconServerOff,
        title: 'Server error',
        description:
            'Something went wrong on our side. Please try again later.',
    },
    503: {
        icon: IconBarrierBlock,
        title: 'Service unavailable',
        description:
            'The application is temporarily unavailable. Please check back soon.',
    },
};

/**
 * Rendered by the exception handler, possibly without shared props.
 */
export default function ErrorPage({ status }: { status: keyof typeof errors }) {
    const { t } = useTranslation();
    const {
        icon: Icon,
        title: titleKey,
        description: descriptionKey,
    } = errors[status];
    // The shared props are missing when the error happens before the middleware.
    const { locale, translations } = usePage<{
        locale?: string;
        translations?: Record<string, string>;
    }>().props;

    useLayoutEffect(() => {
        if (locale && translations) {
            syncTranslations(locale, translations);
        }
    }, [locale, translations]);

    const title = t(titleKey);
    const description = t(descriptionKey);

    return (
        <>
            <Head title={title} />

            <main className="flex min-h-svh bg-background">
                <Empty>
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <Icon />
                        </EmptyMedia>
                        <EmptyTitle>
                            <h1>
                                {status} - {title}
                            </h1>
                        </EmptyTitle>
                        <EmptyDescription>{description}</EmptyDescription>
                    </EmptyHeader>
                    <EmptyContent>
                        <Button
                            nativeButton={false}
                            render={<Link href={dashboard()} />}
                        >
                            {t('Back to dashboard')}
                        </Button>
                    </EmptyContent>
                </Empty>
            </main>
        </>
    );
}
