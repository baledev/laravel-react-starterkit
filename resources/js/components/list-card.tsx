import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { IconInbox } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Empty,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Skeleton } from '@/components/ui/skeleton';
import { useTranslation } from 'react-i18next';

/**
 * A short list of records, such as the latest ones, with a link to all of them.
 * An index page uses `DataTable` instead.
 */
export function ListCard<TItem extends { id: number | string }>({
    title,
    description,
    href,
    items,
    children,
    emptyMessage = 'Nothing here yet.',
}: {
    title: string;
    description?: ReactNode;
    /** Where "View all" leads. The button is left out without it. */
    href?: InertiaLinkProps['href'];
    items: TItem[];
    /** Renders the content of one row. */
    children: (item: TItem) => ReactNode;
    emptyMessage?: string;
}) {
    const { t } = useTranslation();
    return (
        <Card>
            <CardHeader>
                <CardTitle>{t(title)}</CardTitle>
                {description && (
                    <CardDescription>{description}</CardDescription>
                )}
                {href && (
                    <CardAction>
                        <Button
                            variant="outline"
                            size="sm"
                            nativeButton={false}
                            render={<Link href={href} />}
                        >
                            {t('View all')}
                        </Button>
                    </CardAction>
                )}
            </CardHeader>
            <CardContent>
                {items.length === 0 ? (
                    <Empty>
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <IconInbox />
                            </EmptyMedia>
                            <EmptyTitle>{t(emptyMessage)}</EmptyTitle>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <ul className="divide-y">
                        {items.map((item) => (
                            <li
                                key={item.id}
                                className="py-3 first:pt-0 last:pb-0"
                            >
                                {children(item)}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export function ListCardSkeleton({ rows = 5 }: { rows?: number }) {
    return (
        <Card>
            <CardHeader>
                <Skeleton className="h-5 w-32" />
                <Skeleton className="h-5 w-48" />
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {Array.from({ length: rows }, (_, index) => (
                    <Skeleton key={index} className="h-10 w-full" />
                ))}
            </CardContent>
        </Card>
    );
}
