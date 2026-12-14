@extends('portfolio-admin.layout')

@section('title', __('admin.profile'))

@section('content')
    <div class="page-top softgroup-spotlight">
        <h1>{{ __('admin.profile') }}</h1>
        <nav class="actions" aria-label="{{ __('admin.profile') }}">
            <a class="button secondary" href="#company-details">{{ __('admin.company_details') }}</a>
            <a class="button secondary" href="#section-visibility">{{ __('admin.section_visibility') }}</a>
            <a class="button secondary" href="#site-logo-title">{{ __('admin.logo') }}</a>
        </nav>
    </div>
    <section id="section-visibility" class="panel admin-form media-settings" aria-labelledby="section-visibility-title">
        <h2 id="section-visibility-title">{{ __('admin.section_visibility') }}</h2>
        @error('visible')<p class="error" role="alert">{{ $message }}</p>@enderror
        <div class="form-grid">
            @foreach (\App\Enums\PortfolioHomeSection::cases() as $section)
                <form class="visibility-field" method="POST" action="{{ route('portfolio-admin.profile.sections.update', ['section' => $section]) }}">
                    @csrf
                    @method('PATCH')
                    <span>{{ $section->label() }}</span>
                    @include('portfolio-admin.visibility-switch', ['visibilityName' => 'visible', 'active' => $profile->sectionVisible($section), 'label' => __('admin.visibility_for', ['name' => $section->label()]), 'submitOnChange' => true])
                    <noscript><button class="button secondary" type="submit">{{ __('admin.save') }}</button></noscript>
                </form>
            @endforeach
        </div>
    </section>
    <section class="panel admin-form media-settings" aria-labelledby="site-logo-title">
        <h2 id="site-logo-title">{{ __('admin.logo') }}</h2>
        <div class="media-fields">
            <img class="site-logo-preview" src="{{ $logoUrl ?? asset('softgroup-logo.png') }}" alt="{{ __('admin.logo') }}">
            <div class="admin-form">
                <form id="site-logo-upload" method="POST" enctype="multipart/form-data"
                    action="{{ route('portfolio-admin.profile.logo.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="site-logo">{{ __('admin.logo_file') }}</label>
                        <input id="site-logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" required
                            aria-describedby="site-logo-help @error('logo') site-logo-error @enderror" @error('logo') aria-invalid="true" @enderror>
                        <small id="site-logo-help">{{ __('admin.logo_upload_help') }}</small>
                        @error('logo')<small id="site-logo-error" class="error">{{ $message }}</small>@enderror
                    </div>
                </form>
                <div class="actions">
                    <button class="button primary" type="submit" form="site-logo-upload">{{ __('admin.save') }}</button>
                    @if ($logoUrl)
                        <form method="POST" action="{{ route('portfolio-admin.profile.logo.destroy') }}"
                            data-confirm="{{ __('admin.confirm_delete_logo') }}" onsubmit="return window.confirm(this.dataset.confirm)">
                            @csrf
                            @method('DELETE')
                            <button class="button danger" type="submit">{{ __('admin.delete') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
    <form class="panel admin-form media-settings" method="POST" enctype="multipart/form-data"
        action="{{ route('portfolio-admin.profile.photo.update') }}">
        @csrf
        @method('PUT')
        <h2>{{ __('portfolio.profile_photo') }}</h2>
        <div class="media-fields">
            <img class="about-photo-preview" src="{{ route('portfolio-admin.profile.photo.preview') }}" alt="{{ __('portfolio.profile_photo') }}">
            <div class="admin-form">
                <div class="field">
                    <label for="about-photo">{{ __('admin.about_photo_file') }}</label>
                    <input id="about-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                        aria-describedby="about-photo-help @error('photo') about-photo-error @enderror" @error('photo') aria-invalid="true" @enderror>
                    <small id="about-photo-help">{{ __('admin.about_photo_help') }}</small>
                    @error('photo')<small id="about-photo-error" class="error">{{ $message }}</small>@enderror
                </div>
                <div class="visibility-field">
                    <span>{{ __('admin.visibility') }}</span>
                    @include('portfolio-admin.visibility-switch', ['visibilityName' => 'visible', 'active' => (bool) old('visible', $profile->aboutPhotoVisible()), 'label' => __('admin.visibility'), 'submitOnChange' => false])
                    @error('visible')<small class="error">{{ $message }}</small>@enderror
                </div>
                <div><button class="button primary" type="submit">{{ __('admin.save') }}</button></div>
            </div>
        </div>
    </form>
    <form class="admin-form" method="POST" action="{{ route('portfolio-admin.profile.update') }}">
        @csrf
        @method('PUT')
        <section id="company-details" class="panel">
            <h2>{{ __('admin.company_details') }}</h2>
            <div class="form-grid">
                @include('portfolio-admin.fields', ['prefix' => 'details', 'fields' => $fields['details'], 'values' => $sharedDetails])
            </div>
        </section>
        @include('portfolio-admin.translations', ['translatedFields' => $fields['translations'], 'translations' => $profile->translations])
        <div><button class="button primary" type="submit">{{ __('admin.save') }}</button></div>
    </form>
@endsection

