<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Direktori Sumber Template Pack Contoh (HTML/CSS/JS)
    |--------------------------------------------------------------------------
    */
    'packs_path' => database_path('seeders/template-packs'),

    /*
    |--------------------------------------------------------------------------
    | Direktori Ekstraksi Pack & Batas Upload ZIP
    |--------------------------------------------------------------------------
    */
    'storage_dir' => 'template-packs',
    'max_zip_kb' => 15360, // 15 MB
    'max_extracted_bytes' => 31457280, // 30 MB
    'max_entries' => 250,
];
