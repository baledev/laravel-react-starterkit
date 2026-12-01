import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { Icon as TablerIcon } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardAction,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useTranslation } from 'react-i18next';

export type SectionCard = {
    /** What the value counts. Also the key of the card. */
    label: string;
    value: ReactNode;
    /** Shown before the badge label and after the footer title. */
    icon?: TablerIcon;
    badge?: ReactNode;
    /** The first line of the footer. */
    title?: ReactNode;
    /** The second, muted line of the footer. */
    description?: ReactNode;
    /** Makes the whole card a link. */
    href?: InertiaLinkProps['href'];
};

// The columns follow the width of the nearest `@container/main` element.
const grid =
    'grid grid-cols-1 gap-4 *:data-[slot=card]:bg-linear-to-t *:data-[slot=card]:from-primary/5 *:data-[slot=card]:to-card *:data-[slot=card]:shadow-xs @xl/main:grid-cols-2 @5xl/main:grid-cols-4 dark:*:data-[slot=card]:bg-card';

// No divider or fill of its own, so the gradient of the card runs through it.
const footer = 'flex-col items-start gap-1.5 border-t-0 bg-transparent pt-0';

/**
 * A row of headline figures, after the "section cards" of the shadcn dashboard
 * block.
 */
export function SectionCards({ cards }: { cards: SectionCard[] }) {
    const { t } = useTranslation();
    return (
        <div className={grid}>
            {cards.map((card) => (
                <Card
                    key={card.label}
                    className="@container/card relative has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-ring has-[a:hover]:ring-foreground/25"
                >
                    <CardHeader>
                        <CardDescription>
                            {card.href ? (
                                // Stretched over the card, so all of it can be clicked.
                                <Link
                                    href={card.href}
                                    className="outline-none after:absolute after:inset-0"
                                >
                                    {t(card.label)}
                                </Link>
                            ) : (
                                t(card.label)
                            )}
                        </CardDescription>
                        <CardTitle className="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl">
                            {card.value}
                        </CardTitle>
                        {card.badge && (
                            <CardAction>
                                <Badge variant="outline">
                                    {card.icon && <card.icon />}
                                    {card.badge}
                                </Badge>
                            </CardAction>
                        )}
                    </CardHeader>
                    {(card.title || card.description) && (
                        <CardFooter className={`${footer} text-sm`}>
                            {card.title && (
                                <div className="line-clamp-1 flex gap-2 font-medium">
                                    {card.title}
                                    {card.icon && (
                                        <card.icon className="size-4" />
                                    )}
                                </div>
                            )}
                            {card.description && (
                                <div className="text-muted-foreground">
                                    {card.description}
                                </div>
                            )}
                        </CardFooter>
                    )}
                </Card>
            ))}
        </div>
    );
}

export function SectionCardsSkeleton({ count = 4 }: { count?: number }) {
    return (
        <div className={grid}>
            {Array.from({ length: count }, (_, index) => (
                <Card key={index}>
                    <CardHeader>
                        <Skeleton className="h-5 w-24" />
                        <Skeleton className="h-8 w-16" />
                    </CardHeader>
                    <CardFooter className={footer}>
                        <Skeleton className="h-5 w-32" />
                        <Skeleton className="h-5 w-44" />
                    </CardFooter>
                </Card>
            ))}
        </div>
    );
}
