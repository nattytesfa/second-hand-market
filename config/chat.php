<?php

return [

    // Chat message content is stored as plain text.
    'message_max' => 2000,

    // Polling interval used by the conversation page JavaScript.
    'poll_interval_ms' => 4000,

    // Number of messages initially rendered on the conversation page.
    'history_limit' => 100,

    'inbox_per_page' => 20,

    'preview_limit' => 90,

    /*
    |--------------------------------------------------------------------------
    | Rate limits (requests per minute)
    |--------------------------------------------------------------------------
    |
    | These limits are applied by named Laravel rate limiters on the chat and
    | reporting routes. Polling has a higher limit because the chat page
    | refreshes every few seconds.
    |
    */
    'rate_limits' => [
        'messages' => 20,
        'conversations' => 10,
        'reports' => 10,
        'poll' => 120,
    ],

];
