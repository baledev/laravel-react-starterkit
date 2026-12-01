import { Deferred, Head, Link, usePage } from '@inertiajs/react';
import type { TFunction } from 'i18next';
import {
    IconClock,
    IconLayoutGrid,
    IconLinkOff,
    IconUserCheck,
    IconUserX,
} from '@tabler/icons-react';
import type { Icon as TablerIcon } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { DateTime } from '@/components/date-time';
import { ListCard, ListCardSkeleton } from '@/components/list-card';
import { SectionCards, SectionCardsSkeleton } from '@/components/section-cards';
import type { SectionCard } from '@/components/section-cards';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { useFormatter } from '@/hooks/use-formatter';
import type { Formatter } from '@/lib/format';
import { userStatuses } from '@/lib/user-statuses';
import { dashboard } from '@/routes';
import { index as auditLogIndex } from '@/routes/admin/audit-log';
import { index as signInsIndex } from '@/routes/admin/sign-ins';
import { index as usersIndex } from '@/routes/admin/users';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type {
    RecentChange,
    RecentSignIn,
    UserStats,
    UserStatus,
} from '@/types';
import { useTranslation } from 'react-i18next';

/** Each prop is sent only to users who may see it, and arrives after the page. */
type Props = {
    userStats?: UserStats;
    recentSignIns?: RecentSignIn[];
    failedSignIns?: number;
    recentChanges?: RecentChange[];
};

const statusCards: Record<UserStatus, { title: string; icon: TablerIcon }> = {
    active: { title: 'Can sign in', icon: IconUserCheck },
    pending: { title: 'Waiting to be activated', icon: IconClock },
    expired: { title: 'Needs a new activation link', icon: IconLinkOff },
    deactivated: { title: 'Access has been shut off', icon: IconUserX },
};

function userCards(
    stats: UserStats,
    t: TFunction,
    { number }: Formatter,
): SectionCard[] {
    const description =
        stats.total === 1
            ? '{{count}} of {{total}} account'
            : '{{count}} of {{total}} accounts';

    return (Object.keys(statusCards) as UserStatus[]).map((status) => ({
        ...statusCards[status],
        title: t(statusCards[status].title),
        label: userStatuses[status].label,
        value: number(stats[status]),
        badge: `${Math.round((stats[status] / Math.max(stats.total, 1)) * 100)}%`,
        description: t(description, {
            count: number(stats[status]),
            total: number(stats.total),
        }),
        href: usersIndex({ query: { filters: { status: [status] } } }),
    }));
}

function ActivityRow({
    title,
    description,
    createdAt,
    badge,
}: {
    title: string;
    description: string;
    createdAt: string;
    badge?: ReactNode;
}) {
    return (
        <div className="flex items-start justify-between gap-4">
            <div className="min-w-0">
                <p className="truncate font-medium">{title}</p>
                <p className="truncate text-muted-foreground">{description}</p>
            </div>
            <div className="flex shrink-0 flex-col items-end gap-1">
                {badge}
                <span className="text-xs text-muted-foreground">
                    <DateTime value={createdAt} />
                </span>
            </div>
        </div>
    );
}

export default function Dashboard({
    userStats,
    recentSignIns,
    failedSignIns,
    recentChanges,
}: Props) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const formatter = useFormatter();

    return (
        <>
            <Head title={t('Dashboard')} />

            <div className="@container/main flex flex-1 flex-col gap-4 p-4 md:gap-6 md:py-6 lg:px-6">
                {auth.can.manageUsers && (
                    <Deferred
                        data="userStats"
                        fallback={<SectionCardsSkeleton />}
                    >
                        {userStats && (
                            <SectionCards
                                cards={userCards(userStats, t, formatter)}
                            />
                        )}
                    </Deferred>
                )}

                {auth.can.viewAuditLog && (
                    <div className="grid items-start gap-4 md:gap-6 @3xl/main:grid-cols-2">
                        <Deferred
                            data={['recentSignIns', 'failedSignIns']}
                            fallback={<ListCardSkeleton />}
                        >
                            {recentSignIns && (
                                <ListCard
                                    title="Recent sign-ins"
                                    description={t(
                                        'Failed attempts in the last 24 hours: {{count}}',
                                        {
                                            count: formatter.number(
                                                failedSignIns ?? 0,
                                            ),
                                        },
                                    )}
                                    href={signInsIndex()}
                                    items={recentSignIns}
                                    emptyMessage="No sign-ins yet."
                                >
                                    {(signIn) => (
                                        <ActivityRow
                                            title={signIn.email ?? t('Unknown')}
                                            description={signIn.method}
                                            createdAt={signIn.createdAt}
                                            badge={
                                                <Badge
                                                    variant={
                                                        signIn.successful
                                                            ? 'secondary'
                                                            : 'destructive'
                                                    }
                                                >
                                                    {signIn.successful
                                                        ? t('Successful')
                                                        : t('Failed')}
                                                </Badge>
                                            }
                                        />
                                    )}
                                </ListCard>
                            )}
                        </Deferred>

                        <Deferred
                            data="recentChanges"
                            fallback={<ListCardSkeleton />}
                        >
                            {recentChanges && (
                                <ListCard
                                    title="Recent changes"
                                    description={t(
                                        'Changes to accounts and roles',
                                    )}
                                    href={auditLogIndex()}
                                    items={recentChanges}
                                    emptyMessage="No changes yet."
                                >
                                    {(change) => (
                                        <ActivityRow
                                            title={change.event}
                                            description={t(
                                                '{{subject}} · by {{actor}}',
                                                {
                                                    subject: change.subject,
                                                    actor:
                                                        change.actor ??
                                                        t('System'),
                                                },
                                            )}
                                            createdAt={change.createdAt}
                                        />
                                    )}
                                </ListCard>
                            )}
                        </Deferred>
                    </div>
                )}

                {!auth.can.manageUsers && !auth.can.viewAuditLog && (
                    <Empty>
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <IconLayoutGrid />
                            </EmptyMedia>
                            <EmptyTitle>
                                {t('Welcome, {{name}}', {
                                    name: auth.user.name,
                                })}
                            </EmptyTitle>
                            <EmptyDescription>
                                {t(
                                    'There is nothing to show here yet. In the meantime, check your profile and secure your account.',
                                )}
                            </EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent className="flex-row justify-center">
                            <Button
                                nativeButton={false}
                                render={<Link href={editProfile()} />}
                            >
                                {t('Edit profile')}
                            </Button>
                            <Button
                                variant="outline"
                                nativeButton={false}
                                render={<Link href={editSecurity()} />}
                            >
                                {t('Security settings')}
                            </Button>
                        </EmptyContent>
                    </Empty>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
