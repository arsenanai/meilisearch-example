<?php

return [
    'user_agent' => env('SCRAPER_USER_AGENT', 'Mozilla/5.0'),
    'timeout'    => (int) env('SCRAPER_TIMEOUT', 15),
];
