<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('portfolio_entries')->insertOrIgnore([
            'section' => 'services',
            'slug' => 'softgroup-service-support',
            'position' => 40,
            'translations' => json_encode([
                'uz' => [
                    'name' => 'Texnik xizmat va rivojlantirish',
                    'text' => 'Mavjud sayt va tizimlarni yangilaymiz, nosozliklarni bartaraf etamiz va yangi funksiyalar qo‘shamiz.',
                ],
                'en' => [
                    'name' => 'Maintenance and improvements',
                    'text' => 'Update existing websites and systems, resolve defects, and add features as your needs change.',
                ],
                'ru' => [
                    'name' => 'Поддержка и развитие',
                    'text' => 'Обновляем действующие сайты и системы, исправляем ошибки и добавляем новые функции.',
                ],
            ], JSON_THROW_ON_ERROR),
            'details' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve service content that administrators may have edited.
    }
};
