<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        /** @var array<string, array<string, array{summary: string, items: list<string>}>> $descriptions */
        $descriptions = json_decode(File::get(__DIR__.'/data/softgroup-service-descriptions.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($descriptions): void {
            $services = DB::table('portfolio_entries')
                ->where('section', 'services')
                ->whereIn('slug', array_keys($descriptions))
                ->lockForUpdate()
                ->get(['id', 'slug', 'translations']);

            foreach ($services as $service) {
                $translations = json_decode($service->translations, true, flags: JSON_THROW_ON_ERROR);

                foreach ($descriptions[$service->slug] as $locale => $description) {
                    $items = array_map(static fn (string $item): string => '<li>'.e($item).'</li>', $description['items']);
                    $translations[$locale]['text'] = [
                        'html' => '<p>'.e($description['summary']).'</p><ul>'.implode('', $items).'</ul>',
                    ];
                }

                DB::table('portfolio_entries')->where('id', $service->id)->update([
                    'translations' => json_encode($translations, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }
        }, 3);
    }

    public function down(): void
    {
        // Keep service descriptions that administrators may have edited.
    }
};
