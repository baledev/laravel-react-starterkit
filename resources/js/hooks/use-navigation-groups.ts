import { usePage } from '@inertiajs/react';
import {
    IconHistory,
    IconLayoutGrid,
    IconLogin,
    IconShieldCheck,
    IconUsers,
} from '@tabler/icons-react';
import { resourceNavItems } from '@/lib/resource-nav-items';
import { dashboard } from '@/routes';
import { index as auditLogIndex } from '@/routes/admin/audit-log';
import { index as rolesIndex } from '@/routes/admin/roles';
import { index as signInsIndex } from '@/routes/admin/sign-ins';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavItem } from '@/types';

export type NavigationGroup = { label: string; items: NavItem[] };

/** The navigation links the signed-in user may see, grouped as in the sidebar. */
export function useNavigationGroups(): NavigationGroup[] {
    const { auth } = usePage().props;

    const accessItems: NavItem[] = [];
    const logItems: NavItem[] = [];

    if (auth.can.manageUsers) {
        accessItems.push({
            title: 'Users',
            href: usersIndex(),
            icon: IconUsers,
        });
    }

    if (auth.can.manageRoles) {
        accessItems.push({
            title: 'Roles',
            href: rolesIndex(),
            icon: IconShieldCheck,
        });
    }

    if (auth.can.viewAuditLog) {
        logItems.push(
            { title: 'Audit log', href: auditLogIndex(), icon: IconHistory },
            { title: 'Sign-ins', href: signInsIndex(), icon: IconLogin },
        );
    }

    return [
        {
            label: 'Platform',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: IconLayoutGrid,
                },
            ],
        },
        {
            label: 'Resources',
            items: resourceNavItems.filter((item) => auth.can[item.can]),
        },
        { label: 'Access Control', items: accessItems },
        { label: 'Logs', items: logItems },
    ];
}
