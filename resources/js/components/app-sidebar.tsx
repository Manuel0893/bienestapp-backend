import { Link, usePage } from '@inertiajs/react';
import {
    CalendarClock,
    BarChart3,
    ClipboardList,
    Inbox,
    LayoutGrid,
    ScrollText,
    Users,
} from 'lucide-react';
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
import { index as auditoriaIndex } from '@/routes/panel/auditoria';
import { index as casosIndex } from '@/routes/panel/casos';
import { index as metricasIndex } from '@/routes/panel/metricas';
import { index as registroIndex } from '@/routes/panel/registro';
import { index as turnosIndex } from '@/routes/panel/turnos';
import { index as usuariosIndex } from '@/routes/panel/usuarios';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

// Solo se muestra a quienes tienen ficha profesional.
const casosNavItem: NavItem = {
    title: 'Casos',
    href: casosIndex(),
    icon: Inbox,
};

const registroNavItem: NavItem = {
    title: 'Registro',
    href: registroIndex(),
    icon: ClipboardList,
};

const turnosNavItem: NavItem = {
    title: 'Guardia',
    href: turnosIndex(),
    icon: CalendarClock,
};

// Solo para supervisores.
const metricasNavItem: NavItem = {
    title: 'Métricas del piloto',
    href: metricasIndex(),
    icon: BarChart3,
};

// Solo para administradores.
const usuariosNavItem: NavItem = {
    title: 'Usuarios',
    href: usuariosIndex(),
    icon: Users,
};

const auditoriaNavItem: NavItem = {
    title: 'Auditoría',
    href: auditoriaIndex(),
    icon: ScrollText,
};

export function AppSidebar() {
    const { auth } = usePage().props;
    const items = [
        ...mainNavItems,
        ...(auth.puedeVerCasos
            ? [casosNavItem, registroNavItem, turnosNavItem]
            : []),
        ...(auth.puedeVerMetricas ? [metricasNavItem] : []),
        ...(auth.esAdministrador ? [usuariosNavItem, auditoriaNavItem] : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
