<footer class="studio-footer">
    <div class="portfolio-container flex flex-wrap items-center gap-x-6 gap-y-4">
        <a href="{{ $locale->publicUrl() }}" class="display text-xl font-bold" aria-label="{{ __('portfolio.nav.home') }}">
            @include('portfolio.brand')
        </a>
        <span class="text-sm text-muted">© {{ now($site['time_zone'] ?? 'Asia/Tashkent')->year }} {{ $site['name'] ?? 'Softgroup' }}</span>
        @if (!empty($site['github']) || !empty($site['linkedin']))
            <div class="flex flex-wrap gap-4 text-sm text-muted sm:ml-auto">
                @if (!empty($site['github']))
                    <a class="hover:text-sage" href="{{ $site['github'] }}">GitHub</a>
                @endif
                @if (!empty($site['linkedin']))
                    <a class="hover:text-sage" href="{{ $site['linkedin'] }}">LinkedIn</a>
                @endif
            </div>
        @endif
    </div>
</footer>
