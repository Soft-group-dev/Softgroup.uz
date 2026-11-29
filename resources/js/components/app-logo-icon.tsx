import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({ className }: { className?: string }) {
    const { logoUrl } = usePage<{ logoUrl: string }>().props;

    return (
        <span
            className={cn('softgroup-wordmark', className)}
            aria-hidden="true"
        >
            <img src={logoUrl} width={512} height={512} alt="" />
        </span>
    );
}
