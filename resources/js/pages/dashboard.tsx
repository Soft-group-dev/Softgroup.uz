import { Head, Link, usePage } from '@inertiajs/react';
import {
    ExternalLink,
    FileText,
    LayoutGrid,
    List,
    Plus,
    Settings2,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import {
    portfolioHomeUrl,
    portfolioSectionIcons,
} from '@/lib/portfolio-navigation';
import { dashboard } from '@/routes';
import {
    create as createPortfolioEntry,
    index as portfolioEntries,
} from '@/routes/portfolio-admin/entries';
import { edit as portfolioSettings } from '@/routes/portfolio-admin/profile';
import { edit as portfolioResume } from '@/routes/portfolio-admin/resume';
import { edit as editProfile } from '@/routes/profile';
import type { PortfolioAdminNavigation } from '@/types';

export default function Dashboard({
    siteName,
    activeEntries = {},
}: {
    siteName?: string | null;
    activeEntries?: Record<string, number>;
}) {
    const { portfolioAdmin } = usePage<{
        portfolioAdmin: PortfolioAdminNavigation | null;
    }>().props;

    return (
        <>
            <Head title={portfolioAdmin?.title ?? 'Dashboard'} />
            <div
                className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8"
                lang={portfolioAdmin?.locale}
            >
                <header className="softgroup-spotlight flex flex-wrap items-center justify-between gap-5 rounded-2xl px-5 py-7 sm:px-8 sm:py-9">
                    <div className="grid gap-1">
                        <h1 className="font-display text-3xl font-medium tracking-tight sm:text-4xl">
                            {portfolioAdmin?.title ?? 'Dashboard'}
                        </h1>
                        {siteName && siteName !== 'Softgroup' && (
                            <p className="text-sm text-muted-foreground">
                                {siteName}
                            </p>
                        )}
                    </div>
                    {portfolioAdmin && (
                        <Button asChild variant="outline">
                            <a href={portfolioHomeUrl(portfolioAdmin.locale)}>
                                {portfolioAdmin.site}
                                <ExternalLink aria-hidden />
                            </a>
                        </Button>
                    )}
                </header>

                {portfolioAdmin ? (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {portfolioAdmin.sections.map(({ id, title }) => {
                            const Icon =
                                portfolioSectionIcons[id] ?? LayoutGrid;

                            return (
                                <Card
                                    key={id}
                                    className="softgroup-panel gap-5 rounded-2xl py-5"
                                >
                                    <CardHeader className="gap-4 px-5">
                                        <span className="grid size-10 place-items-center rounded-lg border bg-accent text-accent-foreground">
                                            <Icon
                                                className="size-5"
                                                aria-hidden
                                            />
                                        </span>
                                        <h2 className="font-display text-lg font-semibold">
                                            {title}
                                        </h2>
                                        <CardDescription>
                                            {portfolioAdmin.activeEntries.replace(
                                                ':count',
                                                String(activeEntries[id] ?? 0),
                                            )}
                                        </CardDescription>
                                    </CardHeader>
                                    <CardFooter className="mt-auto flex-wrap gap-2 px-5">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <a
                                                href={portfolioEntries.url(id)}
                                                aria-label={`${title} – ${portfolioAdmin.list}`}
                                            >
                                                <List aria-hidden />
                                                {portfolioAdmin.list}
                                            </a>
                                        </Button>
                                        <Button asChild size="sm">
                                            <a
                                                href={createPortfolioEntry.url(
                                                    id,
                                                )}
                                                aria-label={`${title} – ${portfolioAdmin.add}`}
                                            >
                                                <Plus aria-hidden />
                                                {portfolioAdmin.add}
                                            </a>
                                        </Button>
                                    </CardFooter>
                                </Card>
                            );
                        })}
                        {[
                            {
                                title: portfolioAdmin.profile,
                                href: portfolioSettings.url(),
                                Icon: Settings2,
                            },
                            {
                                title: portfolioAdmin.resume,
                                href: portfolioResume.url(),
                                Icon: FileText,
                            },
                        ].map(({ title, href, Icon }) => (
                            <Card
                                key={href}
                                className="softgroup-panel gap-5 rounded-2xl py-5"
                            >
                                <CardHeader className="gap-4 px-5">
                                    <span className="grid size-10 place-items-center rounded-lg border bg-accent text-accent-foreground">
                                        <Icon className="size-5" aria-hidden />
                                    </span>
                                    <h2 className="font-display text-lg font-semibold">
                                        {title}
                                    </h2>
                                </CardHeader>
                                <CardFooter className="mt-auto px-5">
                                    <Button asChild size="sm" variant="outline">
                                        <a
                                            href={href}
                                            aria-label={`${title} – ${portfolioAdmin.edit}`}
                                        >
                                            {portfolioAdmin.edit}
                                        </a>
                                    </Button>
                                </CardFooter>
                            </Card>
                        ))}
                    </div>
                ) : (
                    <div>
                        <Button asChild variant="outline">
                            <Link href={editProfile()}>
                                <Settings2 aria-hidden />
                                Profile settings
                            </Link>
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
