@php
    $heroFirst = filled($site['hero_first'] ?? null) ? $site['hero_first'] : __('portfolio.hero_first');
    $heroSecond = filled($site['hero_second'] ?? null) ? $site['hero_second'] : __('portfolio.hero_second');
    $heroIntro = filled($site['hero_intro'] ?? null) ? $site['hero_intro'] : __('portfolio.hero_intro');
    $technologies = $entries->get('projects', collect())
        ->filter(fn ($project) => $project->projectSectionVisible('stack'))
        ->flatMap(fn ($project) => $project->details['stack'] ?? [])
        ->unique();
    $technologies = $technologies->take(4)->concat($technologies->intersect(['Python']))->unique();
@endphp

<section id="home" class="layers-hero">
    <div class="layers-artwork" aria-hidden="true" data-hero-artwork>
        <img src="{{ config('portfolio.hero_poster') }}" alt="" fetchpriority="high">
        @foreach ([true, false] as $first)
            <video @class(['is-active' => $first]) muted loop playsinline preload="none" disablepictureinpicture
                data-src="{{ config('portfolio.hero_video') }}"></video>
        @endforeach
    </div>
    <div class="portfolio-container layers-inner">
        <div class="layers-copy">
            <h1 class="layers-headline">
                <span><span data-hero-line>{{ $heroFirst }}</span></span>
                <span><span data-hero-line>{{ $heroSecond }}</span></span>
            </h1>
            <div class="layers-intro studio-rich-text" data-hero-lift>{{ \App\Support\PortfolioRichText::render($heroIntro) }}</div>
            <div class="layers-actions" data-hero-lift>
                <a href="{{ $homeSections['contact'] ? '#contact' : $site['telegram_url'] }}" class="studio-action studio-action-primary">
                    {{ $site['hero_cta'] ?? __($homeSections['contact'] ? 'portfolio.discuss_project' : 'portfolio.connect') }} <span aria-hidden="true">↗</span>
                </a>
                @if ($homeSections['work'])
                    <a href="#work" class="studio-action studio-action-secondary">{{ __('portfolio.explore') }}</a>
                @endif
                @if ($site['resume'] ?? null)
                    <a href="{{ $site['resume'] }}" download class="studio-action studio-action-secondary">{{ __('portfolio.download_resume') }}</a>
                @endif
            </div>
        </div>
        @if ($homeSections['work'] && $homeSections['expertise'] && $technologies->isNotEmpty())
            <ul class="layers-technologies" aria-label="{{ __('portfolio.technologies') }}">
                @foreach ($technologies as $technology)
                    <li data-hero-lift>{{ $technology }}</li>
                @endforeach
            </ul>
        @endif
        @if ($homeSections['services'])
            <ul class="layers-services" data-hero-lift>
                @foreach ($entries->get('services', collect())->take(3) as $service)
                    <li><a href="#service-{{ $service->id }}">{{ $service->localized()['name'] ?? '' }} <span aria-hidden="true">↘</span></a></li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
