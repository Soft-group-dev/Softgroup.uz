<?php

namespace App\Http\Controllers;

use App\Enums\PortfolioLocale;
use App\Enums\PortfolioSection;
use App\Enums\ProjectApplicationPlatform;
use App\Models\PortfolioEntry;
use App\Models\PortfolioProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioController extends Controller
{
    public function home(): View
    {
        $profile = PortfolioProfile::findOrNew(PortfolioProfile::SINGLETON_ID);
        $entries = PortfolioEntry::query()->active()->ordered()->get()->groupBy(fn (PortfolioEntry $entry) => $entry->section->value);
        $homeSections = $profile->sectionVisibility();
        $homeSections['services'] = $homeSections['services'] && $entries->has(PortfolioSection::Services->value);

        return view('portfolio.home', [
            'locale' => PortfolioLocale::from(app()->getLocale()),
            'site' => $this->site($profile),
            'homeSections' => $homeSections,
            'entries' => $entries,
        ]);
    }

    public function show(string $slug): View
    {
        $projects = PortfolioEntry::query()->active()->where('section', PortfolioSection::Projects)->ordered()->get();
        $index = $projects->search(fn (PortfolioEntry $entry) => $entry->slug === $slug);

        abort_if($index === false, 404);

        $profile = PortfolioProfile::findOrNew(PortfolioProfile::SINGLETON_ID);

        $homeSections = $profile->sectionVisibility();
        $homeSections['services'] = $homeSections['services']
            && PortfolioEntry::query()->active()->where('section', PortfolioSection::Services)->exists();

        return view('portfolio.project', [
            'locale' => PortfolioLocale::from(app()->getLocale()),
            'site' => $this->site($profile),
            'homeSections' => $homeSections,
            'entry' => $projects[$index],
            'next' => $projects[($index + 1) % $projects->count()],
        ]);
    }

    public function sitemap(): Response
    {
        $slugs = PortfolioEntry::query()->active()->where('section', PortfolioSection::Projects)->ordered()->pluck('slug');
        $urls = collect(PortfolioLocale::cases())->flatMap(
            fn (PortfolioLocale $locale) => $slugs->map(fn (string $slug) => $locale->publicUrl($slug))->prepend($locale->publicUrl()),
        );

        return response()->view('portfolio.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml']);
    }

    public function downloadApplication(string $slug, ProjectApplicationPlatform $platform): StreamedResponse
    {
        $project = PortfolioEntry::query()->active()
            ->where('section', PortfolioSection::Projects)
            ->where('slug', $slug)
            ->firstOrFail();
        abort_unless($project->projectSectionVisible('downloads'), 404);

        $path = $project->application($platform)['path'];
        $disk = Storage::disk('local');
        abort_unless($path !== null && $disk->exists($path), 404);

        $name = $slug.'-'.$platform->value.'.'.pathinfo($path, PATHINFO_EXTENSION);

        return $disk->download($path, $name, [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function robots(): Response
    {
        $sitemap = route('sitemap');

        return response("User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: {$sitemap}\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /** @return array<string, bool|string|array{html: string}|null> */
    private function site(PortfolioProfile $profile): array
    {
        $site = $profile->localized();

        return array_replace($site, [
            'telegram_url' => $site['telegram_url'] ?? config('portfolio.telegram_url'),
            'resume' => $profile->resumeVisible() ? $profile->resumeUrl() : null,
            'logo' => $profile->logoUrl(),
        ]);
    }
}
