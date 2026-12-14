<?php

return [
    /*
    | Phase 1 publishes every chapter as free. The entitlement check is already
    | wired; flip this flag to enforce it without touching code.
    */
    'entitlement_enforcement' => (bool) env('ENTITLEMENT_ENFORCEMENT', false),

    /*
    | Backend-controlled defaults, all overridable in .env.
    */
    'reader_defaults' => [
        'font_size' => 18,
        'line_height' => 1.7,
        'font_family' => 'literata',
        'theme' => 'paper',
        'text_width' => 'medium',
    ],
];
