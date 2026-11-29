<section class="panel" aria-labelledby="project-applications-title">
    <h2 id="project-applications-title">{{ __('portfolio.project.downloads') }}</h2>
    @foreach (['application_files', 'application_urls', 'remove_application_files'] as $group)
        @error($group)<p class="error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    <div class="form-grid">
        @foreach (\App\Enums\ProjectApplicationPlatform::cases() as $platform)
            @php
                $key = $platform->value;
                $application = $entry->application($platform);
                $extensions = $platform->extensions();
                $url = old('application_urls.'.$key, $application['url']);
            @endphp
            <div class="admin-form" role="group" aria-labelledby="application-{{ $key }}-title">
                <h3 id="application-{{ $key }}-title">{{ $platform->label() }}</h3>
                <div class="field">
                    <label for="application-{{ $key }}-file">{{ __('admin.application_file') }}</label>
                    <input id="application-{{ $key }}-file" type="file" name="application_files[{{ $key }}]"
                        accept=".{{ implode(',.', $extensions) }}"
                        aria-describedby="application-{{ $key }}-help @error('application_files.'.$key) application-{{ $key }}-file-error @enderror"
                        @error('application_files.'.$key) aria-invalid="true" @enderror>
                    <small id="application-{{ $key }}-help">{{ __('admin.application_file_help', ['formats' => strtoupper(implode(', ', $extensions)), 'max' => $platform::MAX_UPLOAD_MB]) }}</small>
                    @error('application_files.'.$key)<small id="application-{{ $key }}-file-error" class="error">{{ $message }}</small>@enderror
                </div>
                @if ($application['path'] !== null)
                    <div class="admin-form">
                        <small class="muted">{{ __('admin.application_saved_file', ['name' => $application['name'] ?? basename($application['path'])]) }}</small>
                        <label class="actions">
                            <input type="checkbox" name="remove_application_files[{{ $key }}]" value="1" @checked(old('remove_application_files.'.$key))>
                            {{ __('admin.application_remove_file') }}
                        </label>
                        @error('remove_application_files.'.$key)<small class="error">{{ $message }}</small>@enderror
                    </div>
                @endif
                <div class="field">
                    <label for="application-{{ $key }}-url">{{ __('admin.application_url') }}</label>
                    <input id="application-{{ $key }}-url" type="url" name="application_urls[{{ $key }}]"
                        value="{{ is_string($url) ? $url : '' }}" placeholder="https://"
                        @error('application_urls.'.$key) aria-invalid="true" aria-describedby="application-{{ $key }}-url-error" @enderror>
                    @error('application_urls.'.$key)<small id="application-{{ $key }}-url-error" class="error">{{ $message }}</small>@enderror
                </div>
            </div>
        @endforeach
    </div>
</section>
