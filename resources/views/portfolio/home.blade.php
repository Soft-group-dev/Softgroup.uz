@extends('portfolio.layout')

@php
    use App\Support\PortfolioRichText;

    $showExpertise = $homeSections['expertise'] && $entries->has('skills');
    $showPrinciples = $homeSections['principles'] && $entries->has('principles');
@endphp

@section('content')
    @include('portfolio.nav')
    <main class="softgroup-home">
        @if ($homeSections['home'])
            @include('portfolio.hero')
        @else
            <h1 class="sr-only">{{ $site['name'] ?? 'Softgroup' }}</h1>
        @endif

        @if ($homeSections['services'])
            <section id="services" class="studio-section">
                <div class="portfolio-container home-services">
                    <div class="home-section-heading" data-reveal>
                        <h2 class="display h-lg">{{ __('portfolio.nav.services') }}</h2>
                        <p>{{ __('portfolio.services_intro') }}</p>
                    </div>
                    <ul class="home-service-list">
                        @foreach ($entries->get('services', []) as $entry)
                            @php($service = $entry->localized())
                            <li id="service-{{ $entry->id }}" class="scroll-mt-4" data-reveal>
                                <article class="studio-service">
                                    <h3 class="display text-2xl font-semibold">{{ $service['name'] ?? '' }}</h3>
                                    @if ($service['text'] ?? null)
                                        <div class="studio-rich-text mt-3 text-sm/6 text-muted lg:text-base/7">{{ PortfolioRichText::render($service['text']) }}</div>
                                    @endif
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if ($homeSections['work'])
            <section id="work" class="studio-section studio-work">
                <div class="portfolio-container">
                    <h2 class="display h-lg home-section-title" data-reveal>{{ __('portfolio.selected_work') }}</h2>
                    <ul class="studio-projects">
                        @foreach ($entries->get('projects', []) as $entry)
                            <li class="min-w-0" data-reveal>
                                @include('portfolio.project-card', ['project' => $entry->localized(), 'images' => $entry->galleryImages(), 'url' => $locale->publicUrl($entry->slug)])
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if ($homeSections['about'] || $showExpertise || $showPrinciples)
            <div class="studio-section">
                <div class="portfolio-container">
                    @if ($homeSections['about'])
                        <section id="about" class="studio-about studio-glass scroll-mt-4" aria-labelledby="about-title" data-reveal>
                            <h2 id="about-title" class="display h-lg font-bold">{{ $site['about_title'] ?? __('portfolio.about_company') }}</h2>
                            <div class="space-y-5 text-base/7 text-muted md:text-lg/8">
                                @foreach (['about_first', 'about_second'] as $field)
                                    @php($description = filled($site[$field] ?? null) ? $site[$field] : __('portfolio.'.$field))
                                    <div class="studio-rich-text">{{ PortfolioRichText::render($description) }}</div>
                                @endforeach
                                @if ($site['location'] ?? null)
                                    <p class="studio-kicker">{{ __('portfolio.based_in', ['location' => $site['location']]) }}</p>
                                @endif
                            </div>
                        </section>
                    @endif

                    @if ($showExpertise)
                        <section id="expertise" class="scroll-mt-4" aria-labelledby="expertise-title">
                            <h2 id="expertise-title" @class(['display mb-6 text-3xl font-semibold', 'mt-12' => $homeSections['about']])>{{ __('portfolio.technologies') }}</h2>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($entries->get('skills') as $entry)
                                    @php($skill = $entry->localized())
                                    <div id="skill-{{ $entry->getKey() }}" class="studio-tech studio-glass scroll-mt-4">
                                        <h3 class="mb-3 font-semibold">{{ $skill['name'] }}</h3>
                                        <ul class="flex flex-wrap gap-2">
                                            @foreach ($skill['established'] ?? [] as $item)
                                                <li class="rounded-md bg-forest px-3 py-1.5 font-mono text-xs">{{ $item }}</li>
                                            @endforeach
                                            @foreach ($skill['learning'] ?? [] as $item)
                                                <li class="rounded-md border border-emerald px-3 py-1.5 font-mono text-xs text-muted">{{ $item }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                    @if ($showPrinciples)
                        <section id="principles" class="scroll-mt-4" aria-labelledby="principles-title">
                            <h2 id="principles-title" @class(['display mb-5 text-3xl font-semibold', 'mt-10' => $homeSections['about'] || $showExpertise])>{{ __('portfolio.philosophy') }}</h2>
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($entries->get('principles') as $entry)
                                    <li class="studio-rich-text rounded-full border border-emerald px-4 py-2 text-sm wrap-anywhere text-muted">{{ PortfolioRichText::render($entry->localized()['name']) }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            </div>
        @endif

        @if ($homeSections['journey'] && $entries->has('journey'))
            <section id="journey" class="studio-section studio-work">
                <div class="portfolio-container studio-process">
                    <h2 class="display h-lg font-bold" data-reveal>{{ __('portfolio.nav.journey') }}</h2>
                    <ol class="grid gap-3">
                        @foreach ($entries->get('journey') as $entry)
                            @php($step = $entry->localized())
                            <li class="studio-step studio-glass" data-reveal>
                                <span class="studio-step-label">{{ $step['when'] ?? '' }}</span>
                                <div>
                                    <h3 class="display text-2xl leading-tight font-semibold">{{ $step['name'] }}</h3>
                                    @if (!empty($step['text']))
                                        <div class="studio-rich-text mt-2 text-sm/6 text-muted">{{ PortfolioRichText::render($step['text']) }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @if ($homeSections['contact'])
            <section id="contact" class="studio-section">
                <div class="portfolio-container">
                    <div class="studio-contact" data-reveal>
                        <div class="home-contact-art" aria-hidden="true">
                            <img src="{{ config('portfolio.hero_poster') }}" alt="" loading="lazy" decoding="async">
                            <canvas data-infinity></canvas>
                        </div>
                        <h2 class="display h-lg relative">{{ $site['contact_first'] ?? __('portfolio.contact_first') }}<br>{{ $site['contact_second'] ?? __('portfolio.contact_second') }}</h2>
                        <div class="relative mt-7 flex flex-wrap items-center justify-center gap-3">
                            <a href="{{ $site['telegram_url'] }}" class="studio-action studio-action-primary">{{ __('portfolio.connect') }} <span aria-hidden="true">↗</span></a>
                            @if ($site['email'] ?? null)
                                <a href="mailto:{{ $site['email'] }}" class="studio-action studio-action-secondary max-w-full break-all">{{ $site['email'] }}</a>
                                <button type="button" hidden data-copy-email="{{ $site['email'] }}" data-copied="{{ __('portfolio.copied') }}" data-failed="{{ __('portfolio.copy_failed') }}"
                                    class="cursor-pointer px-2 py-2 text-sm text-muted transition hover:text-ivory" aria-live="polite">{{ __('portfolio.copy_email') }}</button>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('portfolio.footer')
@endsection
