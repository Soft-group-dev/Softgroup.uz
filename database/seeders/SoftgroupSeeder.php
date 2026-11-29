<?php

namespace Database\Seeders;

use App\Enums\PortfolioSection;
use App\Models\PortfolioEntry;
use App\Models\PortfolioProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SoftgroupSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{profile: array{details: array<string, bool|string|null>, translations: array<string, array<string, string|null>>}, entries: list<array<string, mixed>>} $content */
        $content = json_decode(File::get(__DIR__.'/data/portfolio.json'), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($content): void {
            $profile = PortfolioProfile::query()->lockForUpdate()->find(PortfolioProfile::SINGLETON_ID);
            if ($profile === null || ($profile->details['brand'] ?? null) === 'softgroup') {
                return;
            }

            $branding = Arr::only($content['profile']['details'], ['name', 'short', 'brand', 'about_photo_visible']);
            $profile->update([
                'details' => array_replace($profile->details, $branding, ['resume_visible' => false]),
                'translations' => array_replace_recursive($profile->translations, $content['profile']['translations']),
            ]);

            PortfolioEntry::query()->where('section', PortfolioSection::Journey)->active()->update(['is_active' => false]);
            foreach ($content['entries'] as $entry) {
                if ($entry['section'] === PortfolioSection::Journey->value) {
                    PortfolioEntry::create($entry);
                }
            }
        }, 3);
    }
}
