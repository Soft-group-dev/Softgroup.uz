<article class="studio-project studio-glass group" data-project-card data-depth-card>
    @include('portfolio.project-gallery', ['images' => $images, 'name' => $project['name'], 'detailed' => false])

    <div class="flex flex-1 flex-col gap-3 p-5 md:p-6">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                @if ($project['category'] ?? null)
                    <p class="mb-2 text-xs font-medium text-sage">{{ $project['category'] }}</p>
                @endif
                <h3 class="display text-xl leading-tight font-semibold wrap-break-word md:text-2xl">
                    <a href="{{ $url }}" class="after:absolute after:inset-0 after:z-10 group-hover:text-sage focus-visible:text-sage">{{ $project['name'] }}</a>
                </h3>
            </div>
            <span class="studio-project-arrow" aria-hidden="true">↗</span>
        </div>
        @php($solution = $entry->projectSectionVisible('solution') ? ($project['solution'] ?? null) : null)
        @if ($about = \App\Support\PortfolioRichText::plain($project['about'] ?? $solution ?? $project['category'] ?? null))
            <p class="line-clamp-3 text-sm/5 wrap-break-word text-muted">{{ $about }}</p>
        @endif

        @if ($entry->projectSectionVisible('stack') && !empty($project['stack']))
            <ul class="mt-auto flex flex-wrap gap-1.5 pt-1">
                @foreach ($project['stack'] as $technology)
                    <li class="max-w-full rounded-md bg-emerald px-2 py-1 font-mono text-xs/4 wrap-break-word text-ivory">{{ $technology }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($entry->projectSectionVisible('links') && (!empty($project['github']) || !empty($project['live'])))
        <div class="flex flex-wrap gap-x-4 gap-y-2 border-t border-emerald/70 px-5 py-3 text-sm text-sage md:px-6">
            @if (!empty($project['github']))
                <a class="relative z-20 underline-offset-4 hover:underline" href="{{ $project['github'] }}">GitHub</a>
            @endif
            @if (!empty($project['live']))
                <a class="relative z-20 underline-offset-4 hover:underline" href="{{ $project['live'] }}">{{ __('portfolio.live') }}</a>
            @endif
        </div>
    @endif
</article>
