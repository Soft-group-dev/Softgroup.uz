<?php

return [
    'admin_password' => env('PORTFOLIO_ADMIN_PASSWORD'),

    'profile' => [
        'translations' => [
            'hero_first' => 'text', 'hero_second' => 'text', 'hero_intro' => 'textarea',
            'location' => 'text', 'status' => 'text',
            'about_title' => 'text', 'about_first' => 'textarea', 'about_second' => 'textarea',
            'award_event' => 'text', 'award_title' => 'text', 'award_text' => 'textarea',
            'contact_first' => 'text', 'contact_second' => 'text', 'seo_description' => 'textarea',
        ],
        'details' => [
            'name' => 'text', 'short' => 'text', 'email' => 'email',
            'github' => 'url', 'linkedin' => 'url', 'time_zone' => 'timezone',
        ],
    ],
];
