@php($navigation = array_intersect_key(__('portfolio.nav'), array_filter($homeSections)))
@php($isProject = isset($pageSlug))
@php($homeUrl = $isProject ? $locale->publicUrl() : '')
@php($navigation = !$isProject && $entries->has('journey') ? $navigation : \Illuminate\Support\Arr::except($navigation, ['journey']))

<header class="studio-nav" data-studio-nav>
    <div class="portfolio-container studio-nav-shell studio-glass">
        <a href="{{ $homeUrl }}#top" class="display text-xl font-bold" aria-label="{{ __('portfolio.nav.home') }}">
            @include('portfolio.brand')
        </a>
        <nav aria-label="{{ __('portfolio.navigation') }}" class="studio-nav-links hidden lg:flex">
            @foreach ($navigation as $id => $label)
                <a href="{{ $homeUrl }}#{{ $id === 'home' ? 'top' : $id }}" @if ($isProject && $id === 'work') aria-current="location" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2 sm:gap-4">
            <div class="hidden min-[28rem]:block">@include('portfolio.languages')</div>
            @include('portfolio.theme-toggle')
            <details class="relative lg:hidden">
                <summary class="cursor-pointer list-none rounded-full border border-emerald px-3 py-2.5 text-sm sm:px-4">{{ __('portfolio.menu') }}</summary>
                <nav aria-label="{{ __('portfolio.navigation') }}" class="studio-nav-menu studio-glass">
                    @foreach ($navigation as $id => $label)
                        <a href="{{ $homeUrl }}#{{ $id === 'home' ? 'top' : $id }}" @if ($isProject && $id === 'work') aria-current="location" @endif>{{ $label }}</a>
                    @endforeach
                    <div class="border-t border-emerald px-4 py-3 min-[28rem]:hidden">@include('portfolio.languages')</div>
                </nav>
            </details>
        </div>
    </div>
</header>

