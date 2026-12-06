<?php

return [
    'site_url' => 'https://pinkpincer.co.uk',

    // Identity pages for PinkCrab (the builder, not the fictional pub), each read from its own primary source on 6 Dec 2026 (PIN-1003).
    // LinkedIn (146933678) is behind a sign-in wall and Google Business Profile (/g/11_07mb3wk) shows no business, so neither is listed.
    'publisher_profiles' => [
        'https://find-and-update.company-information.service.gov.uk/company/14867072',
        'https://github.com/Pink-Crab',
        'https://in-a-box.online/',
    ],

    'analytics' => [
        'gtm_id' => 'GTM-KJWGQ8ZR',
        'clarity_id' => 'zo03p4ixcs',
        'umami_id' => '794d66af-fe35-4a58-9369-d8a27494ce82',
    ],

    // The local form must be explicitly enabled on the dev box. Production defaults to off.
    // Its recipient is the email field of the pinkcrab_details global (App\Support\LocalEnquiry::recipient).
    'local_enquiry_enabled' => env('PINCER_LOCAL_ENQUIRY_ENABLED', false),

    // Strict-Transport-Security, sent only on HTTPS requests. No includeSubDomains: sibling hosts are not ours.
    'hsts_max_age' => (int) env('PINCER_HSTS_MAX_AGE', 31536000),

    // /built-with/ describes the site from its own blueprints and routes. Anything listed here is left out of it.
    'built_with' => [
        'hidden_collections' => [],
        'hidden_globals' => [],
        'hidden_containers' => [],
    ],
];
