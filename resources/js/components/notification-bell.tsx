import { Link, usePage } from '@inertiajs/react';
import { IconBell } from '@tabler/icons-react';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/notifications';
import { useTranslation } from 'react-i18next';

/** A link to the notifications page that shows how many are unread. */
export function NotificationBell() {
    const { t } = useTranslation();
    const { unreadNotifications: unread } = usePage().props;

    return (
        <Button
            variant="ghost"
            size="icon-sm"
            className="relative"
            aria-label={
                unread > 0
                    ? t('Notifications, {{count}} unread', { count: unread })
                    : t('Notifications')
            }
            render={<Link href={index()} data-test="notification-bell" />}
        >
            <IconBell />
            {unread > 0 && (
                <span
                    data-test="notification-badge"
                    className="absolute -top-1 -right-1 flex min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[0.625rem] leading-4 font-medium text-white"
                >
                    {unread > 99 ? '99+' : unread}
                </span>
            )}
        </Button>
    );
}
