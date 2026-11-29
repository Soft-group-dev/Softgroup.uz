import AppLogo from '@/components/app-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="softgroup-workspace flex min-h-svh flex-col items-center justify-center gap-6 p-4 sm:p-6 md:p-10">
            <div className="softgroup-panel w-full max-w-md rounded-2xl p-5 sm:p-8">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <a
                            href={home.url()}
                            className="flex items-center gap-2 font-medium"
                        >
                            <AppLogo className="[--softgroup-logo-width:6rem]" />
                        </a>

                        <div className="space-y-2 text-center">
                            <h1 className="font-display text-2xl font-medium tracking-tight">
                                {title}
                            </h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
