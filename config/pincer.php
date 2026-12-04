<?php

return [
    // Fictional demo: pages carry noindex until the owner decides otherwise.
    'noindex' => env('PINCER_NOINDEX', true),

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
