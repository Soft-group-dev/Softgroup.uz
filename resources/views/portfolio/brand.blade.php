@if ($site['logo'] ?? null)
    <img src="{{ $site['logo'] }}" alt="{{ $site['short'] ?? 'Softgroup' }}" class="h-8 max-w-24 object-contain sm:max-w-32">
@else
    <span class="studio-wordmark">Soft<span>group</span></span>
@endif
