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

    const navItems: NavItem[] = [...mainNavItems];

    if (auth.can.manageUsers) {
        navItems.push({ title: 'Users', href: usersIndex(), icon: Users });
    }

    if (auth.can.manageRoles) {
        navItems.push({
            title: 'Roles',
            href: rolesIndex(),
            icon: ShieldCheck,
        });
    }

    if (auth.can.viewAuditLog) {
        navItems.push(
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
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
