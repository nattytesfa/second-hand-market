<?php

return [

    'images' => [
        'disk' => 'public',
        'directory' => 'marketplace/items',
        'max_per_item' => 8,
        'min_per_item' => 1,
        'max_kilobytes' => 5120,
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_width' => 1600,
        'max_height' => 1600,
        'jpeg_quality' => 82,
    ],

    'views' => [
        // Repeated views from the same session within this window are ignored.
        'dedupe_minutes' => 30,
    ],

    'listing' => [
        'title_min' => 5,
        'title_max' => 120,
        'description_min' => 20,
        'description_max' => 5000,
        'price_min' => 1,
        'price_max' => 999_999_999.99,
        'purchase_year_min' => 1970,
    ],

    // Editable defaults for the Phase 4 admin settings screen. The stored
    // values in marketplace_settings take precedence once an admin saves them.
    'featured' => [
        'price' => 0,
        'duration_days' => 7,
        'max_duration_days' => 365,
    ],

];
