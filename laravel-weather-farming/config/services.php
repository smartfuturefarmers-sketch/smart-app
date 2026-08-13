<?php

return [
    'mail' => [
        'transport' => env('MAIL_MAILER', 'log'),
    ],

    // The weather dashboard uses Open-Meteo (no key required) by default —
    // see App\Services\WeatherService::fetchForecast(). If you switch to a
    // commercial provider, add its config here, e.g.:
    // 'weather' => [
    //     'base_url' => env('WEATHER_PROVIDER_BASE_URL'),
    //     'key' => env('WEATHER_PROVIDER_KEY'), // only if your provider needs one
    // ],

    // Reverse/forward geocoding uses OpenStreetMap Nominatim + Open-Meteo's
    // geocoding API (both no key required) — see App\Services\GeocodingService.
    // Add config here if you switch to a commercial geocoder.
];
