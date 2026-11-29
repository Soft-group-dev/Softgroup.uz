<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class PortfolioRichText
{
    public static function supports(string $type): bool
    {
        return in_array($type, ['rich', 'rich-inline'], true);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $fields
     * @return array<string, mixed>
     */
    public static function normalizeFields(array $values, array $fields): array
    {
        foreach ($fields as $field => $type) {
            $value = $values[$field] ?? null;
            if (! self::supports($type) || ! is_array($value) || array_keys($value) !== ['html']) {
                continue;
            }

            $html = $value['html'];
            if ($html === null) {
                $values[$field] = null;
            } elseif (is_string($html) && mb_strlen($html) <= 10000) {
                $html = self::sanitizer($type === 'rich-inline')->sanitize($html);
                $values[$field] = self::htmlToText($html) === '' ? null : ['html' => $html];
            }
        }

        return $values;
    }

    /** @return array<string, list<string>> */
    public static function rules(string $key, mixed $value, bool $required, int $limit, bool $inline = false): array
    {
        $presence = $required ? 'required' : 'nullable';

        if (is_array($value)) {
            $htmlLimit = $inline ? 1000 : $limit;

            return [$key => [$presence, 'array:html'], $key.'.html' => ['required', 'string', 'max:'.$htmlLimit]];
        }

        return [$key => [$presence, 'string', 'max:'.$limit]];
    }

    public static function render(mixed $value): HtmlString
    {
        if (is_array($value) && is_string($value['html'] ?? null)) {
            return new HtmlString(self::sanitizer()->sanitize($value['html']));
        }

        return new HtmlString(is_string($value) && $value !== '' ? '<p>'.nl2br(e($value), false).'</p>' : '');
    }

    public static function plain(mixed $value): string
    {
        return is_array($value) && is_string($value['html'] ?? null)
            ? self::htmlToText((string) self::render($value))
            : (is_string($value) ? $value : '');
    }

    private static function htmlToText(string $html): string
    {
        $html = preg_replace('~</(?:p|h[34]|li)>|<br\s*/?>~i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\p{Z}\x{200B}]+/u', ' ', $text) ?? '');
    }

    private static function sanitizer(bool $inline = false): HtmlSanitizer
    {
        static $sanitizers = [];

        if (! isset($sanitizers[$inline])) {
            $config = (new HtmlSanitizerConfig)
                ->allowElement('a', ['href'])
                ->allowLinkSchemes(['https', 'http', 'mailto'])
                ->allowRelativeLinks()
                ->withMaxInputLength(40000);

            $elements = ['p', 'br', 'strong', 'em', 'code'];
            if (! $inline) {
                $elements = [...$elements, 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote'];
            }

            foreach ($elements as $element) {
                $config = $config->allowElement($element);
            }

            $sanitizers[$inline] = new HtmlSanitizer($config);
        }

        return $sanitizers[$inline];
    }
}
