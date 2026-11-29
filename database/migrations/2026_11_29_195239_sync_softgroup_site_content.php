<?php

use Database\Seeders\SoftgroupSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        /** @var list<array{slug: string, position: int, translations: array<string, array<string, string>>}> $services */
        $services = json_decode(File::get(__DIR__.'/data/softgroup-services.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($services): void {
            (new SoftgroupSeeder)->run();

            $timestamp = now();
            DB::table('portfolio_entries')->insertOrIgnore(array_map(static fn (array $service): array => [
                'section' => 'services',
                'slug' => $service['slug'],
                'position' => $service['position'],
                'translations' => json_encode($service['translations'], JSON_THROW_ON_ERROR),
                'details' => '{}',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ], $services));
        }, 3);
    }

    public function down(): void
    {
        // Keep editable site content and archived records on rollback.
    }
};
