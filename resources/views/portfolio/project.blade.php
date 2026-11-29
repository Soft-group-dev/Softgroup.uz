@php
    use App\Enums\ProjectApplicationPlatform;
    use App\Models\PortfolioEntry;
    use App\Support\PortfolioRichText;

    $project = $entry->localized();
    $images = $entry->galleryImages();
    $pageTitle = $project['name'].' · '.($site['name'] ?? 'Softgroup');
    $solution = $entry->projectSectionVisible('solution') ? ($project['solution'] ?? null) : null;
    $pageDescription = PortfolioRichText::plain($project['about'] ?? $solution) ?: null;
    $pageSlug = $entry->slug;
    $metadata = array_filter([$project['category'] ?? null, $project['year'] ?? null]);
    $applications = [];
    if ($entry->projectSectionVisible('downloads')) {
        foreach (ProjectApplicationPlatform::cases() as $platform) {
            $application = $entry->application($platform);
            if ($application['path'] !== null || $application['url'] !== null) {
                $applications[] = [
                    'platform' => $platform,
                    'url' => $application['url'],
                    'downloadUrl' => $application['path'] !== null
                        ? route('portfolio.application.download', ['slug' => $entry->slug, 'platform' => $platform])
                        : null,
                ];
            }
        }
    }
    $downloadUrl = match (count($applications)) {
        0 => null,
        1 => $applications[0]['downloadUrl'] ?? $applications[0]['url'],
        default => '#project-downloads',
    };
    $sections = array_filter(
        PortfolioEntry::PROJECT_SECTIONS,
        fn ($block) => $entry->projectSectionVisible($block) && match ($block) {
            'downloads' => $applications !== [],
            'links' => !empty($project['github']) || !empty($project['live']),
            default => !empty($project[$block]),
        },
    );
@endphp

@extends('portfolio.layout')

@section('content')
    @include('portfolio.nav')
    <main>
        <section class="studio-project-hero">
            <div class="portfolio-container studio-project-heading">
                <div class="min-w-0">
                    <a href="{{ $locale->publicUrl() }}#{{ $homeSections['work'] ? 'work' : 'top' }}" class="text-sm text-muted hover:text-sage"><span aria-hidden="true">←</span> {{ __($homeSections['work'] ? 'portfolio.back_to_work' : 'portfolio.nav.home') }}</a>
                    @if ($metadata !== [])
                        <p class="studio-kicker mt-7">{{ implode(' · ', $metadata) }}</p>
                    @endif
                    <h1 class="display h-lg mt-3 font-bold wrap-anywhere">{{ $project['name'] }}</h1>
                    @if (!empty($project['about']))
                        <div class="studio-rich-text mt-6 max-w-2xl text-[1.0625rem] leading-relaxed text-muted">{{ PortfolioRichText::render($project['about']) }}</div>
                    @endif
                </div>
                <div class="studio-project-cover min-w-0">
                    @include('portfolio.project-gallery', ['images' => $images, 'name' => $project['name'], 'detailed' => true])
                </div>
            </div>
        </section>

        <div class="portfolio-container pb-20">
            @if ($sections !== [])
                <div class="studio-project-details studio-glass">
                    @if (count($sections) > 1 || $downloadUrl !== null)
                        <div class="studio-project-toolbar">
                            @if (count($sections) > 1)
                                <div class="studio-project-tabs" role="tablist" aria-label="{{ __('portfolio.project.details') }}" data-project-tabs hidden>
                                    @foreach ($sections as $block)
                                        <button type="button" id="project-tab-{{ $block }}" class="studio-project-tab" role="tab"
                                            aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="project-{{ $block }}">
                                            {{ __('portfolio.project.'.$block) }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                            @if ($downloadUrl !== null)
                                <a class="studio-action studio-action-primary studio-project-download" href="{{ $downloadUrl }}">
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 3v12m-4-4 4 4 4-4M5 17v4h14v-4"/>
                                    </svg>
                                    {{ __('portfolio.project.download') }}
                                </a>
                            @endif
                        </div>
                    @endif
                    @foreach ($sections as $block)
                        <section id="project-{{ $block }}" class="studio-project-block scroll-mt-4" aria-labelledby="project-title-{{ $block }}">
                            <h2 id="project-title-{{ $block }}" class="display mb-4 text-[1.375rem] font-semibold">{{ __('portfolio.project.'.$block) }}</h2>
                            <div class="min-w-0 wrap-anywhere text-muted">
                                @if ($block === 'downloads')
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($applications as $application)
                                            @php($platform = $application['platform'])
                                            @if ($application['downloadUrl'] !== null)
                                                <a class="studio-action studio-action-primary max-w-full text-center" href="{{ $application['downloadUrl'] }}">
                                                    {{ __('portfolio.application.download', ['platform' => $platform->label()]) }}
                                                </a>
                                            @endif
                                            @if ($application['url'] !== null)
                                                <a class="studio-action studio-action-secondary max-w-full text-center" href="{{ $application['url'] }}">
                                                    {{ __('portfolio.application.open', ['platform' => $platform->label()]) }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @elseif ($block === 'links')
                                    <div class="flex gap-6 text-sage">
                                        @if (!empty($project['github']))
                                            <a class="hover:text-ivory" href="{{ $project['github'] }}">GitHub</a>
                                        @endif
                                        @if (!empty($project['live']))
                                            <a class="hover:text-ivory" href="{{ $project['live'] }}">{{ __('portfolio.live') }}</a>
                                        @endif
                                    </div>
                                @elseif ($block === 'stack')
                                    <ul class="flex flex-wrap gap-2">
                                        @foreach ($project['stack'] as $technology)
                                            <li class="rounded-full border border-emerald bg-forest px-4 py-2 text-sm text-ivory">{{ $technology }}</li>
                                        @endforeach
                                    </ul>
                                @elseif (in_array($block, ['architecture', 'challenges', 'outcomes'], true))
                                    <ul class="list-disc space-y-2 pl-5">
                                        @foreach ($project[$block] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="studio-rich-text">{{ PortfolioRichText::render($project[$block]) }}</div>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
            <div class="studio-project-end studio-glass flex flex-wrap items-center gap-x-8 gap-y-5">
                <a href="{{ config('portfolio.telegram_url') }}" class="studio-action studio-action-primary">{{ __('portfolio.connect') }}</a>
                @if ($entry->isNot($next))
                    <a href="{{ $locale->publicUrl($next->slug) }}" class="display text-xl leading-tight font-semibold hover:text-sage md:text-2xl">{{ __('portfolio.next', ['name' => $next->localized()['name']]) }}</a>
                @endif
            </div>
        </div>
    </main>
    @include('portfolio.footer')
@endsection

