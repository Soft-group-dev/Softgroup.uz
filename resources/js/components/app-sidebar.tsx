import { Link, usePage } from '@inertiajs/react';
import { ExternalLink, FileText, LayoutGrid, Settings2 } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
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
import {
    portfolioHomeUrl,
    portfolioSectionIcons,
} from '@/lib/portfolio-navigation';
import { dashboard } from '@/routes';
import { index as portfolioEntries } from '@/routes/portfolio-admin/entries';
import { edit as portfolioSettings } from '@/routes/portfolio-admin/profile';
import { edit as portfolioResume } from '@/routes/portfolio-admin/resume';
import type { NavItem, PortfolioAdminNavigation } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

export function AppSidebar() {
    const { portfolioAdmin } = usePage<{
        portfolioAdmin: PortfolioAdminNavigation | null;
    }>().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="border-b border-sidebar-border/70 pb-4">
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

            <SidebarContent className="gap-4 py-4">
                <NavMain items={mainNavItems} />
                {portfolioAdmin && (
                    <NavMain
                        label={portfolioAdmin.title}
                        lang={portfolioAdmin.locale}
                        fullPage
                        items={[
                            {
                                title: portfolioAdmin.profile,
                                href: portfolioSettings.url(),
                                icon: Settings2,
                            },
                            {
                                title: portfolioAdmin.resume,
                                href: portfolioResume.url(),
                                icon: FileText,
                            },
                            ...portfolioAdmin.sections.map(({ id, title }) => ({
                                title,
                                href: portfolioEntries.url(id),
                                icon: portfolioSectionIcons[id],
                            })),
                        ]}
                    />
                )}
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border/70">
                <NavFooter
                    items={[
                        {
                            title: portfolioAdmin?.site ?? 'View website',
                            href: portfolioHomeUrl(portfolioAdmin?.locale),
                            icon: ExternalLink,
                        },
                    ]}
                />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
