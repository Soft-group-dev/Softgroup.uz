<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use stdClass;

class SoftgroupSeeder extends Seeder
{
    private const LEGACY_MILESTONES = [
        'Computer Engineering',
        'Laravel & full-stack work',
        'TECH4REGION AI Hackathon',
        'AI experimentation',
        'AI Engineering',
    ];

    public function run(): void
    {
        /** @var array{profile: array{details: array<string, bool|string|null>, translations: array<string, array<string, string|null>>}, entries: list<array<string, mixed>>} $content */
        $content = json_decode(File::get(__DIR__.'/data/portfolio.json'), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($content): void {
            $profileQuery = DB::table('portfolio_profiles')->where('id', 1);
            $profile = (clone $profileQuery)->lockForUpdate()->first(['details', 'translations']);
            if (! $profile instanceof stdClass) {
                return;
            }

            /** @var array<string, mixed> $details */
            $details = json_decode($profile->details, true, flags: JSON_THROW_ON_ERROR);
            $rebrand = ($details['brand'] ?? null) !== 'softgroup';
            if (($details['github'] ?? null) === 'https://github.com/Tabascoussef') {
                $details['github'] = $content['profile']['details']['github'];
                if (! $rebrand) {
                    $profileQuery->update([
                        'details' => json_encode($details, JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
                }
            }

            $legacyJourney = DB::table('portfolio_entries')->where('section', 'journey')->whereNull('details->archived_from_portfolio');
            if (! $rebrand) {
                $legacyJourney->whereIn('translations->en->name', self::LEGACY_MILESTONES);
            }
            foreach ($legacyJourney->lockForUpdate()->get(['id', 'details']) as $entry) {
                /** @var array<string, mixed> $entryDetails */
                $entryDetails = json_decode($entry->details, true, flags: JSON_THROW_ON_ERROR);
                $entryDetails['archived_from_portfolio'] = true;
                DB::table('portfolio_entries')->where('id', $entry->id)->update([
                    'is_active' => false,
                    'details' => json_encode($entryDetails, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }

            if (! $rebrand) {
                return;
            }

            $branding = Arr::only($content['profile']['details'], ['name', 'short', 'brand', 'about_photo_visible']);
            /** @var array<string, mixed> $translations */
            $translations = json_decode($profile->translations, true, flags: JSON_THROW_ON_ERROR);
            $profileQuery->update([
                'details' => json_encode(array_replace($details, $branding, ['resume_visible' => false]), JSON_THROW_ON_ERROR),
                'translations' => json_encode(array_replace_recursive($translations, $content['profile']['translations']), JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);

            foreach ($content['entries'] as $entry) {
                if ($entry['section'] === 'journey') {
                    DB::table('portfolio_entries')->insert([
                        'section' => 'journey',
                        'position' => $entry['position'],
                        'details' => json_encode($entry['details'], JSON_THROW_ON_ERROR),
                        'translations' => json_encode($entry['translations'], JSON_THROW_ON_ERROR),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }, 3);
    }
}
