<?php

return [
    'admin_password' => env('PORTFOLIO_ADMIN_PASSWORD'),
    'ckeditor_license_key' => env('CKEDITOR_LICENSE_KEY'),
    'telegram_url' => 'https://t.me/azimov_Yusuf',

    'hero_video' => 'https://d8j0ntlcm91z4.cloudfront.net/user_38xzZboKViGWJOttwIXH07lWA1P/hf_20260912_104036_bd6924f6-3c8e-417e-8465-6d03c8c2e9e6.mp4',
    'hero_poster' => 'https://d2ol7oe51mr4n9.cloudfront.net/user_38xzZboKViGWJOttwIXH07lWA1P/82e7eb75-c65f-490a-99b5-f3d1cad54200.webp',

    'profile' => [
        'translations' => [
            'hero_first' => 'text', 'hero_second' => 'text', 'hero_intro' => 'rich',
            'location' => 'text', 'hero_cta' => 'text',
            'about_title' => 'text', 'about_first' => 'rich', 'about_second' => 'rich',
            'contact_first' => 'text', 'contact_second' => 'text', 'seo_description' => 'textarea',
        ],
        'details' => [
            'name' => 'text', 'short' => 'text', 'email' => 'email',
            'telegram_url' => 'url', 'github' => 'url', 'linkedin' => 'url', 'time_zone' => 'timezone',
        ],
    ],
];
