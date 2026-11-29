import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function NavMain({
    items,
    label,
    lang,
    fullPage = false,
}: {
    items: NavItem[];
    label?: string;
    lang?: string;
    fullPage?: boolean;
}) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <SidebarGroup className="px-2 py-0" lang={lang}>
            {label && <SidebarGroupLabel>{label}</SidebarGroupLabel>}
            <SidebarMenu>
                {items.map((item) => {
                    const active = isCurrentUrl(item.href);
                    const content = (
                        <>
                            {item.icon && <item.icon />}
                            <span>{item.title}</span>
                        </>
                    );

                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                aria-current={active ? 'page' : undefined}
                                tooltip={{ children: item.title }}
                            >
                                {fullPage ? (
                                    <a href={toUrl(item.href)}>{content}</a>
                                ) : (
                                    <Link href={item.href} prefetch>
                                        {content}
                                    </Link>
                                )}
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
