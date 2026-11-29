@php
    $projects = $entries->get('projects', collect());
    $services = $entries->get('services', collect());
    $automation = $services->firstWhere('slug', 'softgroup-service-automation');
    $ai = $services->firstWhere('slug', 'softgroup-service-ai');
    $projectTechnologies = $projects
        ->filter(fn ($project) => $project->projectSectionVisible('stack'))
        ->flatMap(fn ($project) => $project->details['stack'] ?? [])
        ->unique();
    $technologies = $projectTechnologies->take(4)->concat($projectTechnologies->intersect(['Python']))->unique();
    $poster = asset('media/softgroup-layers.webp');
@endphp

<section id="home" class="layers-hero">
    <div class="portfolio-container layers-inner">
        <div class="layers-copy">
            <p class="layers-company" data-hero-lift>{{ $site['name'] ?? 'Softgroup' }} · {{ __('portfolio.company_type') }}</p>
            <h1 class="layers-headline">
                <span><span data-hero-line>{{ $site['hero_first'] ?? $site['name'] ?? 'Softgroup' }}</span></span>
                <span><span data-hero-line>{{ $site['hero_second'] ?? '' }}</span></span>
            </h1>
            @if ($site['hero_intro'] ?? null)
                <div class="layers-intro studio-rich-text" data-hero-lift>{{ \App\Support\PortfolioRichText::render($site['hero_intro']) }}</div>
            @endif
            <div class="layers-actions" data-hero-lift>
                @if ($homeSections['work'])
                    <a href="#work" class="studio-action studio-action-primary">{{ __('portfolio.explore') }}</a>
                @endif
                <a href="{{ config('portfolio.telegram_url') }}" class="studio-action studio-action-secondary">{{ __('portfolio.connect') }}</a>
                @if ($site['resume'] ?? null)
                    <a href="{{ $site['resume'] }}" download class="studio-action studio-action-secondary">{{ __('portfolio.download_resume') }}</a>
                @endif
            </div>
            @if ($homeSections['work'] || $homeSections['services'])
                <dl class="layers-stats" data-hero-lift>
                    @if ($homeSections['work'])
                        <div><dt>{{ __('portfolio.nav.work') }}</dt><dd>{{ $projects->count() }}</dd></div>
                    @endif
                    @if ($homeSections['services'])
                        <div><dt>{{ __('portfolio.nav.services') }}</dt><dd>{{ count($services) }}</dd></div>
                    @endif
                </dl>
            @endif
        </div>

        <div class="layers-stage">
            @if ($site['about_photo'] ?? null)
                <img src="{{ $site['about_photo'] }}" alt="{{ __('portfolio.profile_photo') }}" decoding="async" class="layers-profile-image">
            @endif
            <div class="layers-artwork" aria-hidden="true" data-hero-artwork>
                <img src="{{ $poster }}" width="1200" height="1200" alt="">
                <video muted loop playsinline preload="none" width="960" height="960" poster="{{ $poster }}"
                    data-src="{{ asset('media/softgroup-layers.mp4') }}"></video>
            </div>
            @if ($homeSections['services'] && $automation)
                <a href="#service-{{ $automation->id }}" class="layers-feature layers-benchmark studio-glass" data-hero-lift>
                    <span class="layers-icon" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                            <path d="M9 10.5 14 6m4.5.5 6 5.5m-2 4-4 7m-4 .5-6-5.5m2-4 11.5.5m-6-6 .5 13.5"/>
                            <circle cx="7.5" cy="14" r="3.25"/><circle cx="16" cy="5.5" r="2.9"/>
                            <circle cx="25" cy="14.5" r="3.25"/><circle cx="16.5" cy="25" r="3"/>
                        </svg>
                    </span>
                    <span>
                        <span class="layers-feature-kicker">{{ __('portfolio.hero_layers.automation.label') }}</span>
                        {{ $automation->localized()['name'] ?? '' }}
                    </span>
                </a>
            @endif
            @if ($homeSections['services'] && $ai)
                <a href="#service-{{ $ai->id }}" class="layers-feature layers-bastion studio-glass" data-hero-lift>
                    <span class="layers-icon" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                            <path d="m16 3 11 6v14l-11 6-11-6V9l11-6Zm0 13 11-7M16 16 5 9m11 7v13M10.5 6 21.5 12.5"/>
                        </svg>
                    </span>
                    <span>
                        <span class="layers-feature-kicker">{{ __('portfolio.hero_layers.ai.label') }}</span>
                        {{ $ai->localized()['name'] ?? '' }}
                    </span>
                </a>
            @endif
        </div>
    </div>

    @if ($homeSections['work'] && $homeSections['expertise'] && $technologies->isNotEmpty())
        <ul class="portfolio-container layers-technologies" aria-label="{{ __('portfolio.technologies') }}">
            @foreach ($technologies as $technology)
                <li data-hero-lift>{{ $technology }}</li>
            @endforeach
        </ul>
    @endif
</section>
