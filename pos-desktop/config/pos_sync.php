<?php

return [
    'api_url' => rtrim((string) env('POS_API_URL', 'https://mypos.zyvora.io/api'), '/'),
    'api_token' => env('POS_API_TOKEN'),
    'timeout' => (int) env('POS_API_TIMEOUT', 20),
];
