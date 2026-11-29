@php
    use App\Support\PortfolioRichText;

    $editorLicenseKey = config('portfolio.ckeditor_license_key') ?: (app()->environment('local', 'testing') ? 'GPL' : null);
@endphp
@foreach ($fields as $field => $type)
    @php
        $key = $prefix ? $prefix.'.'.$field : $field;
        $inputName = $field;
        if ($prefix) {
            $segments = explode('.', $key);
            $inputName = array_shift($segments).'['.implode('][', $segments).']';
        }
        $id = str_replace('.', '-', $key);
        $value = old($key, $values[$field] ?? '');
        $rich = PortfolioRichText::supports($type);
        $editor = $editorLicenseKey && ($rich || $type === 'lines');
        $multiline = $rich || in_array($type, ['textarea', 'lines', 'urls'], true);
        $formatted = $rich && is_array($value) && is_string($value['html'] ?? null);
        if ($formatted) {
            $value = (string) PortfolioRichText::render($value);
            $inputName .= '[html]';
        }
        if (is_array($value)) {
            $value = implode("\n", array_filter($value, 'is_string'));
        }
        $value = is_scalar($value) ? (string) $value : '';
        $error = $errors->first($key) ?: $errors->first($key.'.*');
        $hint = match ($type) {
            'lines', 'urls' => __('admin.line_help'),
            'slug' => __('admin.slug_help'),
            'domain' => __('admin.domain_help'),
            default => null,
        };
    @endphp
    @if ($editor)
        @pushOnce('head', 'portfolio-ckeditor')
            <meta name="ckeditor-license-key" content="{{ $editorLicenseKey }}">
            @vite('resources/js/portfolio-editor.js')
        @endPushOnce
    @endif
    <div @class(['field', 'wide' => $multiline])>
        <label for="{{ $id }}">{{ __('admin.field.'.$field) }}</label>
        @if ($multiline)
            <textarea id="{{ $id }}" name="{{ $inputName }}" rows="{{ $type === 'rich-inline' ? 2 : 4 }}"
                @if (str_starts_with($prefix ?? '', 'translations.')) lang="{{ substr($prefix, 13) }}" @endif
                @if ($editor) data-ckeditor="{{ $type }}" @endif @if ($formatted) data-ckeditor-html @endif
                @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif>{{ $value }}</textarea>
        @else
            <input id="{{ $id }}" name="{{ $inputName }}" value="{{ $value }}"
                type="{{ match ($type) { 'email', 'url' => $type, 'position', 'year' => 'number', default => 'text' } }}"
                @if ($type === 'position') min="0" max="1000000" required @endif
                @if ($type === 'slug') pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxlength="100" @endif
                @if ($type === 'domain') inputmode="url" @endif
                @if ($type === 'timezone') placeholder="Asia/Tashkent" @endif
                @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif>
        @endif
        @if ($hint)<small id="{{ $id }}-hint">{{ $hint }}</small>@endif
        @if ($error)<small id="{{ $id }}-error" class="error">{{ $error }}</small>@endif
    </div>
@endforeach

