<?php

return [
    'admin_password' => env('PORTFOLIO_ADMIN_PASSWORD'),
    'ckeditor_license_key' => env('CKEDITOR_LICENSE_KEY'),
    'telegram_url' => 'https://t.me/azimov_Yusuf',

    'profile' => [
        'translations' => [
            'hero_first' => 'text', 'hero_second' => 'text', 'hero_intro' => 'rich',
            'location' => 'text',
            'about_title' => 'text', 'about_first' => 'rich', 'about_second' => 'rich',
            'contact_first' => 'text', 'contact_second' => 'text', 'seo_description' => 'textarea',
        ],
        'details' => [
            'name' => 'text', 'short' => 'text', 'email' => 'email',
            'github' => 'url', 'linkedin' => 'url', 'time_zone' => 'timezone',
        ],
    ],
];
