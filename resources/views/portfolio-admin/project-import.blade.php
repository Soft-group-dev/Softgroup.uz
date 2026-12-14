<section class="panel" aria-labelledby="import-title">
    <h2 id="import-title">{{ __('admin.import_title') }}</h2>
    <div class="field">
        <label for="project-import">{{ __('admin.import_help') }}</label>
        <input type="file" id="project-import" accept=".txt" @required(!old('translations'))
            data-fields="{{ json_encode($section->translatedFields()) }}"
            data-locales="{{ json_encode(array_column(\App\Enums\PortfolioLocale::cases(), 'value')) }}"
            data-invalid="{{ __('admin.import_invalid') }}"
            data-confirm="{{ __('admin.import_confirm') }}"
            data-success="{{ __('admin.import_success') }}"
            aria-describedby="import-status">
        <small role="status" id="import-status"></small>
    </div>
    <a class="button" id="project-template" download="project.txt">{{ __('admin.import_template') }}</a>
</section>
