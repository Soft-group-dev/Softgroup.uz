<?php

namespace App\Models;

use App\Enums\PortfolioSection;
use App\Enums\ProjectApplicationPlatform;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property PortfolioSection $section
 * @property string|null $slug
 * @property int $position
 * @property bool $is_active
 * @property array<string, array<string, string|list<string>|array{html: string}|null>> $translations
 * @property array<string, string|list<string>|array<string, bool>|null> $details
 */
class PortfolioEntry extends Model
{
    public const PROJECT_SECTIONS = ['stack', 'problem', 'solution', 'role', 'architecture', 'challenges', 'outcomes', 'docs', 'downloads', 'links'];

    protected $fillable = ['section', 'slug', 'position', 'is_active', 'translations', 'details'];

    protected $attributes = [
        'position' => 0,
        'is_active' => true,
        'translations' => '{}',
        'details' => '{}',
    ];

    protected function casts(): array
    {
        return [
            'section' => PortfolioSection::class,
            'position' => 'integer',
            'is_active' => 'boolean',
            'translations' => 'array',
            'details' => 'array',
        ];
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->current()->where('is_active', true);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('details->archived_from_portfolio');
    }

    /** @return array<string, string|list<string>|array{html: string}|array<string, bool>|null> */
    public function localized(): array
    {
        return array_replace(
            $this->details,
            $this->translations[app()->getLocale()] ?? [],
        );
    }

    /** @return array<string, bool> */
    public function projectSectionVisibility(): array
    {
        $visibility = $this->details['section_visibility'] ?? [];
        $states = [];

        if (is_array($visibility)) {
            foreach (self::PROJECT_SECTIONS as $section) {
                $visible = $visibility[$section] ?? null;
                if (is_bool($visible)) {
                    $states[$section] = $visible;
                }
            }
        }

        return $states;
    }

    public function projectSectionVisible(string $section): bool
    {
        $visibility = $this->details['section_visibility'] ?? [];

        return ! is_array($visibility) || ($visibility[$section] ?? true) !== false;
    }

    /** @return list<string> */
    public function imagePaths(): array
    {
        $paths = $this->details['image_paths'] ?? [];

        return is_array($paths) ? array_values(array_filter($paths, is_string(...))) : [];
    }

    /** @return list<string> */
    public function imageUrls(): array
    {
        return array_values(array_filter((array) ($this->details['images'] ?? []), is_string(...)));
    }

    /** @return list<array{reference: string, url: string}> */
    public function galleryItems(): array
    {
        return [
            ...array_map(fn (string $path): array => ['reference' => $path, 'url' => asset('storage/'.$path)], $this->imagePaths()),
            ...array_map(fn (string $url): array => ['reference' => $url, 'url' => $url], $this->imageUrls()),
        ];
    }

    /** @return list<string> */
    public function galleryImages(): array
    {
        return array_column($this->galleryItems(), 'url');
    }

    /** @return array{path: ?string, name: ?string, url: ?string} */
    public function application(ProjectApplicationPlatform $platform): array
    {
        $details = $this->details;
        $value = static function (string $field) use ($platform, $details): ?string {
            $value = $details[$platform->detailKey($field)] ?? null;

            return is_string($value) && $value !== '' ? $value : null;
        };

        return ['path' => $value('path'), 'name' => $value('name'), 'url' => $value('url')];
    }
}
