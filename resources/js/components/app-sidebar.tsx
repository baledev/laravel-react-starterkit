import { Link, usePage } from '@inertiajs/react';
import { History, LayoutGrid, LogIn, ShieldCheck, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { resourceNavItems } from '@/lib/resource-nav-items';
import { dashboard } from '@/routes';
import { index as auditLogIndex } from '@/routes/admin/audit-log';
import { index as rolesIndex } from '@/routes/admin/roles';
import { index as signInsIndex } from '@/routes/admin/sign-ins';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;

    const accessNavItems: NavItem[] = [];
    const logNavItems: NavItem[] = [];

    if (auth.can.manageUsers) {
        accessNavItems.push({
            title: 'Users',
            href: usersIndex(),
            icon: Users,
        });
    }

    if (auth.can.manageRoles) {
        accessNavItems.push({
            title: 'Roles',
            href: rolesIndex(),
            icon: ShieldCheck,
        });
    }

    if (auth.can.viewAuditLog) {
        logNavItems.push(
            { title: 'Audit log', href: auditLogIndex(), icon: History },
            { title: 'Sign-ins', href: signInsIndex(), icon: LogIn },
        );
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            render={<Link href={dashboard()} prefetch />}
                        >
                            <AppLogo />
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain label="Platform" items={mainNavItems} />
                <NavMain
                    label="Resources"
                    items={resourceNavItems.filter(
                        (item) => auth.can[item.can],
                    )}
                />
                <NavMain label="Access Control" items={accessNavItems} />
                <NavMain label="Logs" items={logNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
