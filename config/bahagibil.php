<?php

return [
    // Without a key, people can still type a bill in or try the sample.
    'openrouter_key' => env('OPENROUTER_API_KEY'),
    'model' => env('OPENROUTER_MODEL', 'google/gemini-4-hydrogen'),
    // Reading a photo costs money, so a public site needs a ceiling.
    'reads_per_day' => (int) env('READS_PER_DAY', 200),
    'keep_days' => (int) env('KEEP_DAYS', 30),
    // Set to your proxy's address, or * if only the proxy can reach the app. Otherwise all visitors share one rate limit.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
