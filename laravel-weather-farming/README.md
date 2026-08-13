# SmartFutureFarmers — Weather for Your Farm

A Laravel app that gives small-scale farmers simple, location-aware weather
and farming guidance — either from GPS or a manual search.

## Requirements

| Requirement | Notes |
|---|---|
| **PHP 8.2+** | Matches `composer.json`'s `"php": "^8.2"` constraint |
| **Laravel 11** | `laravel/framework": "^11.0"` |
| **Composer** | Used to install dependencies (`composer install`) |
| **HTTPS/SSL** | **Required in production.** Browsers only allow the Geolocation API (`navigator.geolocation`) on secure origins — `https://` or `localhost`. On a public domain without SSL, the **📍 Use My Location** button will fail in every modern browser; manual search still works. Get a certificate (Let's Encrypt is free) before this goes live as a public demo. |

## Current feature set

- **📍 Use My Location** — browser GPS geolocation (`getCurrentPosition()`,
  requested only on click, never on page load), reverse-geocoded server-side
  to a "Town, Province, Country" label.
- **🔎 Manual search** — always available as a fallback, town/city/coordinates.
- **Weather provider**: [Open-Meteo](https://open-meteo.com) (forecast +
  geocoding) and [OpenStreetMap Nominatim](https://nominatim.org) (reverse
  geocoding). Both are free and require no API key, so the demo works out of
  the box. All requests happen server-side in
  `app/Services/WeatherService.php` and `app/Services/GeocodingService.php`
  — the browser never sees a provider or a credential.
- **Farmer-relevant data**: temperature, feels-like, condition, rain chance,
  humidity, wind, UV index, sunrise/sunset, 7-day forecast.
- **Quick indicators** (🌧️ Rain expected, 💧 Irrigation conditions, 🌱 Good
  planting conditions, ☀️ High heat warning, 💨 Strong wind warning) and a
  plain-language **🌾 Farming Advice** section, clearly labelled as
  suggestions, not guarantees.
- **Friendly GPS error handling** for permission denied, position
  unavailable, timeout, unsupported browsers, and reverse-geocoding/weather
  API failures — always with a path back to manual search.
- **Green agricultural branding** (see palette below), mobile-first,
  large tap targets, accessible labels/roles, no reliance on color alone.

## Project layout

```
app/
  Http/Controllers/WeatherController.php   # GET /, POST /weather/lookup, POST /weather/gps
  Services/WeatherService.php              # Open-Meteo forecast + indicators + advice
  Services/GeocodingService.php            # forward + reverse geocoding
resources/views/
  layouts/app.blade.php                    # SmartFutureFarmers header/footer
  weather/index.blade.php                  # the dashboard
public/
  css/app.css                              # green agricultural theme
  js/app.js                                # GPS + manual search + rendering
routes/web.php
```

## Design palette

| Token | Hex |
|---|---|
| Primary dark green | `#166534` |
| Primary green | `#16A34A` |
| Light green | `#DCFCE7` |
| Accent green | `#22C55E` |
| Background | `#F0FDF4` |
| Text | `#14532D` |
| Warning | `#F59E0B` |
| Danger | `#DC2626` |

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # already included, but harmless if re-run
php artisan serve
```

Then visit http://localhost:8000.

## Switching to a different weather/geocoding provider

The app works out of the box with no keys. If you'd rather use a commercial
provider (e.g. for SLAs or hyper-local accuracy):

1. Add credentials to `.env` (see the commented example in `.env.example`)
   and read them via `config('services.weather.key')`, etc. — never hardcode
   a key in a service class, controller, Blade view, or JS file.
2. Replace the HTTP call inside `WeatherService::fetchForecast()` (and/or
   `GeocodingService::geocodeLocationName()` / `reverseGeocode()`) with a
   call to your provider, keeping the same return shape documented in each
   method's docblock. Everything downstream (indicators, alerts, farming
   advice, the Blade view, and app.js) depends only on that shape, not on
   Open-Meteo/Nominatim specifically.

## Deploying to shared/Laravel hosting

- **Enable HTTPS/SSL first.** The GPS button silently fails on plain HTTP in
  production (browsers block Geolocation on insecure origins) — only
  `localhost` is exempt. Most hosts/Forge/cPanel offer free Let's Encrypt
  certificates.
- Confirm the server runs **PHP 8.2 or newer** and has **Composer** available
  (`php -v`, `composer -V`).
- Point the web server's document root at `public/`, not the project root
  — e.g. if this project lives at `/laravel-weather-farming` on the server,
  your domain/document root should point to `laravel-weather-farming/public`.
- Set `.env` on the server (`APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`,
  `APP_URL=https://yourdomain.tld`, and any weather-provider credentials).
- Run `composer install --no-dev --optimize-autoloader`,
  `php artisan config:cache`, `php artisan route:cache`,
  `php artisan view:cache` as part of your deploy step.
- If your host is cPanel-style shared hosting without a `public/`-as-docroot
  option, either use a subdomain pointed at `public/`, or move the contents
  of `public/` up a level and adjust the two `require` paths in `index.php`
  accordingly (the standard Laravel-on-shared-hosting workaround).
