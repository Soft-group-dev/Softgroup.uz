<?php

namespace App\Enums;

use Symfony\Component\Mime\MimeTypes;

enum ProjectApplicationPlatform: string
{
    case Desktop = 'desktop';
    case Mobile = 'mobile';

    public const MAX_UPLOAD_MB = 100;

    /** @return list<string> */
    public function extensions(): array
    {
        return match ($this) {
            self::Desktop => ['exe', 'msi', 'dmg', 'pkg', 'appimage', 'zip'],
            self::Mobile => ['apk', 'ipa'],
        };
    }

    /** @return list<string> */
    public function mimeTypes(string $extension): array
    {
        $types = MimeTypes::getDefault();

        return array_values(match ($extension) {
            'apk' => ['application/vnd.android.package-archive', 'application/java-archive', ...$types->getMimeTypes('zip')],
            'ipa' => $types->getMimeTypes('zip'),
            'msi' => [...$types->getMimeTypes('msi'), 'application/x-ole-storage', 'application/x-cfb', 'application/vnd.ms-office'],
            'dmg' => [...$types->getMimeTypes('dmg'), 'application/octet-stream'],
            'appimage' => ['application/x-executable', 'application/x-pie-executable', 'application/x-sharedlib'],
            default => $types->getMimeTypes($extension),
        });
    }

    public function label(): string
    {
        return __('portfolio.application.'.$this->value);
    }

    public function detailKey(string $field): string
    {
        return 'application_'.$this->value.'_'.$field;
    }
}
