<?php

return [
    'api_key'        => env('BOSTA_API_KEY', ''),
    'base_url'       => env('BOSTA_BASE_URL', 'https://app.bosta.co/api/v2'),
    'webhook_secret' => env('BOSTA_WEBHOOK_SECRET', ''),
    // Business location ID from Bosta dashboard (pickup location)
    'business_location_id' => env('BOSTA_BUSINESS_LOCATION_ID', ''),

    // Cached detection results — overrides auto-detect when set (avoids re-probing on every sync)
    'resolved_post_strategy_index' => env('BOSTA_RESOLVED_POST_STRATEGY_INDEX'),
    'resolved_date_format_index'   => env('BOSTA_RESOLVED_DATE_FORMAT_INDEX'),
];
