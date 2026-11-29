<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => ($appearance ?? 'dark') === 'dark'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ __('admin.title') }}</title>
    @include('partials.admin-appearance')
    <link rel="icon" href="{{ asset('softgroup-favicon.svg') }}" type="image/svg+xml" sizes="any">
    @vite('resources/css/portfolio-admin.css')
    @stack('head')
</head>
<body>
    <header class="admin-header">
        <div class="admin-header-inner softgroup-panel">
            <a class="admin-brand" href="{{ route('dashboard') }}" aria-label="{{ __('admin.dashboard') }}">
                @include('partials.softgroup-wordmark')
            </a>
            <div class="header-actions">
                <nav class="languages" aria-label="{{ __('admin.language') }}">
                    @foreach (\App\Enums\PortfolioLocale::cases() as $language)
                        <a href="{{ request()->fullUrlWithQuery(['lang' => $language->value]) }}" lang="{{ $language->value }}"
                            @if (app()->getLocale() === $language->value) aria-current="true" @endif>{{ $language->label() }}</a>
                    @endforeach
                </nav>
                <a class="button secondary" href="{{ \App\Enums\PortfolioLocale::from(app()->getLocale())->publicUrl() }}">{{ __('admin.site') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button secondary" type="submit">{{ __('admin.logout') }}</button>
                </form>
            </div>
        </div>
    </header>
    <div class="admin-shell">
        <aside class="admin-sidebar softgroup-panel">
            @include('portfolio-admin.navigation')
        </aside>
        <details class="admin-mobile-nav softgroup-panel">
            <summary>{{ __('portfolio.menu') }}</summary>
            @include('portfolio-admin.navigation')
        </details>
        <main class="admin-body">
            @if (session('status'))
                <p class="status" role="status">{{ session('status') }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>

