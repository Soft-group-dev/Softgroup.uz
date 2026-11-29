@php
    $activeSection = request()->route('section');
    $activeSection = $activeSection instanceof \App\Enums\PortfolioSection ? $activeSection->value : $activeSection;
@endphp

<nav class="admin-navigation" aria-label="{{ __('admin.title') }}">
    <a href="{{ route('dashboard') }}">{{ __('admin.dashboard') }}</a>
    <a href="{{ route('portfolio-admin.profile.edit') }}"
        @if (request()->routeIs('portfolio-admin.profile.*')) aria-current="page" @endif>{{ __('admin.profile') }}</a>
    <a href="{{ route('portfolio-admin.resume.edit') }}"
        @if (request()->routeIs('portfolio-admin.resume.*')) aria-current="page" @endif>{{ __('portfolio.resume') }}</a>
    @foreach (\App\Enums\PortfolioSection::cases() as $item)
        <a href="{{ route('portfolio-admin.entries.index', ['section' => $item->value]) }}"
            @if ($activeSection === $item->value) aria-current="page" @endif>{{ __('admin.sections.'.$item->value) }}</a>
    @endforeach
</nav>
