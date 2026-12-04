<?php

return [
    // Fictional demo: pages carry noindex until the owner decides otherwise.
    'noindex' => env('PINCER_NOINDEX', true),

    // The local form must be explicitly enabled on the dev box. Production defaults to off.
    'local_enquiry_enabled' => env('PINCER_LOCAL_ENQUIRY_ENABLED', false),
    'enquiry_to' => 'hello@pinkcrab.co.uk',
];
