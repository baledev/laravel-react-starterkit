import { Head, Link } from '@inertiajs/react';
import { Construction, FileQuestion, Lock, ServerCrash } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { dashboard } from '@/routes';

const errors = {
    403: {
        icon: Lock,
        title: 'Forbidden',
        description: 'You do not have permission to access this page.',
    },
    404: {
        icon: FileQuestion,
        title: 'Page not found',
        description: 'The page you are looking for does not exist.',
    },
    500: {
        icon: ServerCrash,
        title: 'Server error',
        description:
            'Something went wrong on our side. Please try again later.',
    },
    503: {
        icon: Construction,
        title: 'Service unavailable',
        description:
            'The application is temporarily unavailable. Please check back soon.',
    },
};

/**
 * Rendered by the exception handler, possibly without shared props.
 */
export default function ErrorPage({ status }: { status: keyof typeof errors }) {
    const { icon: Icon, title, description } = errors[status];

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
                            Back to dashboard
                        </Button>
                    </EmptyContent>
                </Empty>
            </main>
        </>
    );
}
