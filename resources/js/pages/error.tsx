import { Head, Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

const errors = {
    403: {
        title: 'Forbidden',
        description: 'You do not have permission to access this page.',
    },
    404: {
        title: 'Page not found',
        description: 'The page you are looking for does not exist.',
    },
    500: {
        title: 'Server error',
        description:
            'Something went wrong on our side. Please try again later.',
    },
    503: {
        title: 'Service unavailable',
        description:
            'The application is temporarily unavailable. Please check back soon.',
    },
};

/**
 * Rendered by the exception handler, possibly without shared props.
 */
export default function ErrorPage({ status }: { status: keyof typeof errors }) {
    const { title, description } = errors[status];

    return (
        <>
            <Head title={title} />

            <main className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 text-center md:p-10">
                <AppLogoIcon className="size-9" />

                <div className="space-y-2">
                    <p className="text-sm font-medium text-muted-foreground">
                        {status}
                    </p>
                    <h1 className="text-xl font-medium">{title}</h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>

                <Button
                    nativeButton={false}
                    render={<Link href={dashboard()} />}
                >
                    Back to dashboard
                </Button>
            </main>
        </>
    );
}
