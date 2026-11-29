import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export default function AppLogo({ className }: { className?: string }) {
    const { name } = usePage().props;

    return (
        <>
            <AppLogoIcon
                className={cn(
                    'group-data-[collapsible=icon]:[--softgroup-logo-width:2rem]',
                    className,
                )}
            />
            <span className="sr-only">{name}</span>
        </>
    );
}
