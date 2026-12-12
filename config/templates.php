<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Visual Builder Feature Flag
    |--------------------------------------------------------------------------
    |
    | GrapesJS disembunyikan sementara dari alur admin ketika bernilai false.
    | Template dikelola melalui Blade Template Pack berbasis manifest.json.
    |
    */
    'enable_builder' => (bool) env('TEMPLATES_ENABLE_BUILDER', false),

    /*
    |--------------------------------------------------------------------------
    | Direktori Template Pack
    |--------------------------------------------------------------------------
    */
    'packs_path' => resource_path('views/templates/packs'),
];
