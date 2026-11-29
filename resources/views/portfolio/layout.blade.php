<!DOCTYPE html>
<html lang="{{ $locale->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d0c11">
    <title>{{ $pageTitle ?? ($site['name'] ?? 'Softgroup').' · '.__('portfolio.company_type') }}</title>
    <meta name="description" content="{{ $pageDescription ?? $site['seo_description'] ?? __('portfolio.og_description') }}">
    <meta property="og:title" content="{{ $pageTitle ?? $site['name'] ?? 'Softgroup' }}">
    <meta property="og:description" content="{{ $pageDescription ?? $site['seo_description'] ?? __('portfolio.og_description') }}">
    <meta property="og:site_name" content="{{ $site['name'] ?? 'Softgroup' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $locale->publicUrl($pageSlug ?? null) }}">
    <link rel="canonical" href="{{ $locale->publicUrl($pageSlug ?? null) }}">
    @foreach (\App\Enums\PortfolioLocale::cases() as $language)
        <link rel="alternate" hreflang="{{ $language->value }}" href="{{ $language->publicUrl($pageSlug ?? null) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ \App\Enums\PortfolioLocale::Uzbek->publicUrl($pageSlug ?? null) }}">
    <link rel="icon" href="{{ asset('softgroup-favicon.svg') }}" type="image/svg+xml" sizes="any">
    <script>
        try {
            if (localStorage.getItem('softgroup-theme') === 'light') {
                document.documentElement.dataset.theme = 'light';
            }
        } catch {
            // Use the default theme when storage is unavailable.
        }
    </script>
    @vite(['resources/css/portfolio.css', 'resources/js/portfolio.js'])
    @if (!isset($pageSlug))
        <script type="application/ld+json">{!! \Illuminate\Support\Js::encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $site['name'] ?? 'Softgroup',
            'logo' => $site['logo'] ?? asset('softgroup-logo.png'),
            'description' => $site['seo_description'] ?? __('portfolio.og_description'),
            'email' => $site['email'] ?? null,
            'url' => $locale->publicUrl(),
        ])) !!}</script>
    @endif
</head>
<body id="top">
    @yield('content')
    <a href="#top" data-back-to-top hidden
        class="studio-action studio-action-primary studio-back-to-top fixed z-40 size-14"
        aria-label="{{ __('portfolio.back_to_top') }}">
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 19V5m-6 6 6-6 6 6"/>
        </svg>
    </a>
</body>
</html>

