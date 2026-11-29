import { Compass, FolderKanban, History, Layers, Wrench } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { home } from '@/routes';
import { home as englishHome } from '@/routes/en';
import { home as russianHome } from '@/routes/ru';

export const portfolioSectionIcons: Partial<Record<string, LucideIcon>> = {
    services: Layers,
    projects: FolderKanban,
    skills: Wrench,
    journey: History,
    principles: Compass,
};

export function portfolioHomeUrl(locale?: string): string {
    switch (locale) {
        case 'en':
            return englishHome.url();
        case 'ru':
            return russianHome.url();
        default:
            return home.url();
    }
}
