<?php

return [
    'url' => rtrim(env('AI_URL', 'http://127.0.0.1:8001'), '/'),
    'token' => env('AI_INTERNAL_TOKEN'),
    'timeout' => max(1, min(60, (int) env('AI_TIMEOUT', 30))),
];
