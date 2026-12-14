<?php

namespace App\Http\Requests\PortfolioAdmin;

use App\Enums\PortfolioLocale;
use App\Support\PortfolioRichText;
use Illuminate\Foundation\Http\FormRequest;

class SaveProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $translations = $this->input('translations');
        if (! is_array($translations)) {
            return;
        }

        $fields = config('portfolio.profile.translations');
        foreach (PortfolioLocale::cases() as $locale) {
            $values = $translations[$locale->value] ?? null;
            if (is_array($values)) {
                $translations[$locale->value] = PortfolioRichText::normalizeFields($values, $fields);
            }
        }
        $this->merge(['translations' => $translations]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [];
        foreach (PortfolioLocale::cases() as $locale) {
            foreach (config('portfolio.profile.translations') as $field => $type) {
                $key = "translations.{$locale->value}.{$field}";
                if (PortfolioRichText::supports($type)) {
                    $rules += PortfolioRichText::rules($key, $this->input($key), true, 3000);

                    continue;
                }
                $rules[$key] = [
                    $field === 'hero_cta' ? 'nullable' : 'required', 'string', $type === 'textarea' ? 'max:3000' : 'max:150',
                ];
            }
        }

        foreach (config('portfolio.profile.details') as $field => $type) {
            $rules["details.{$field}"] = match ($type) {
                'email' => ['nullable', 'email', 'max:254'],
                'url' => ['nullable', 'url:http,https', 'max:2048'],
                'timezone' => ['required', 'timezone:all'],
                default => ['required', 'string', 'max:150'],
            };
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $labels = [];
        foreach (PortfolioLocale::cases() as $locale) {
            foreach (config('portfolio.profile.translations') as $field => $type) {
                $key = "translations.{$locale->value}.{$field}";
                $labels[$key] = $labels[$key.'.html'] = __('admin.field.'.$field).' ('.$locale->label().')';
            }
        }
        foreach (config('portfolio.profile.details') as $field => $type) {
            $labels["details.{$field}"] = __('admin.field.'.$field);
        }

        return $labels;
    }
}
