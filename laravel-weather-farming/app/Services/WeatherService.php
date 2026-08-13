<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

/**
 * WeatherService
 *
 * Fetches weather data from Open-Meteo (https://open-meteo.com), a free
 * weather API that does not require an API key. All requests happen here,
 * server-side — the browser never talks to the weather provider directly
 * and no credentials are ever sent to the frontend.
 *
 * If you'd rather use a commercial provider (e.g. for hyper-local accuracy
 * or SLAs), set WEATHER_PROVIDER_BASE_URL / WEATHER_PROVIDER_KEY in .env
 * (see config/services.php) and swap the HTTP call inside
 * fetchForecast() — everything downstream (indicators, farming advice)
 * works off the normalized shape returned by that method, not any
 * particular provider.
 */
class WeatherService
{
    protected Client $client;

    /**
     * WMO weather codes -> [description, emoji]. Used by Open-Meteo.
     * https://open-meteo.com/en/docs (see "WMO Weather interpretation codes")
     */
    protected const WEATHER_CODES = [
        0 => ['Clear sky', '☀️'],
        1 => ['Mainly clear', '🌤️'],
        2 => ['Partly cloudy', '⛅'],
        3 => ['Overcast', '☁️'],
        45 => ['Fog', '🌫️'],
        48 => ['Depositing rime fog', '🌫️'],
        51 => ['Light drizzle', '🌦️'],
        53 => ['Moderate drizzle', '🌦️'],
        55 => ['Dense drizzle', '🌧️'],
        56 => ['Light freezing drizzle', '🌧️'],
        57 => ['Dense freezing drizzle', '🌧️'],
        61 => ['Slight rain', '🌧️'],
        63 => ['Moderate rain', '🌧️'],
        65 => ['Heavy rain', '🌧️'],
        66 => ['Light freezing rain', '🌧️'],
        67 => ['Heavy freezing rain', '🌧️'],
        71 => ['Slight snow', '🌨️'],
        73 => ['Moderate snow', '🌨️'],
        75 => ['Heavy snow', '🌨️'],
        77 => ['Snow grains', '🌨️'],
        80 => ['Slight rain showers', '🌦️'],
        81 => ['Moderate rain showers', '🌧️'],
        82 => ['Violent rain showers', '⛈️'],
        85 => ['Slight snow showers', '🌨️'],
        86 => ['Heavy snow showers', '🌨️'],
        95 => ['Thunderstorm', '⛈️'],
        96 => ['Thunderstorm with slight hail', '⛈️'],
        99 => ['Thunderstorm with heavy hail', '⛈️'],
    ];

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 8,
            'connect_timeout' => 5,
            'headers' => ['Accept' => 'application/json'],
        ]);
    }

    /**
     * Get weather for a free-text location (manual search). Geocodes the
     * name to coordinates first, then fetches the forecast.
     *
     * @throws Exception
     */
    public function getWeatherByLocationName(string $location, GeocodingService $geocoder): array
    {
        $place = $geocoder->geocodeLocationName($location);

        return $this->fetchForecast($place['latitude'], $place['longitude'], $place['displayName']);
    }

    /**
     * Get weather directly from GPS coordinates, with a pre-resolved
     * display name (from reverse geocoding).
     *
     * @throws Exception
     */
    public function getWeatherByCoordinates(float $latitude, float $longitude, string $displayName): array
    {
        return $this->fetchForecast($latitude, $longitude, $displayName);
    }

    /**
     * Call the weather provider and normalize the response.
     *
     * @return array{
     *     location: string, latitude: float, longitude: float,
     *     temperature: float, feelsLike: float, description: string, conditionEmoji: string,
     *     humidity: int, windSpeed: float, rainfall: float, rainProbability: int,
     *     uvIndex: ?float, sunrise: ?string, sunset: ?string,
     *     forecast: array<int, array{day: string, date: string, conditionEmoji: string, description: string, high: float, low: float, rainProbability: int}>
     * }
     *
     * @throws Exception
     */
    protected function fetchForecast(float $latitude, float $longitude, string $displayName): array
    {
        try {
            $response = $this->client->get('https://api.open-meteo.com/v1/forecast', [
                'query' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m',
                    'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,uv_index_max,sunrise,sunset',
                    'timezone' => 'auto',
                    'forecast_days' => 7,
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
        } catch (GuzzleException $e) {
            Log::warning('Weather provider request failed', [
                'lat' => $latitude,
                'lon' => $longitude,
                'error' => $e->getMessage(),
            ]);

            throw new Exception('We could not reach the weather service right now. Please try again shortly.');
        }

        if (! isset($data['current'], $data['daily'])) {
            throw new Exception('The weather service returned an unexpected response. Please try again.');
        }

        $current = $data['current'];
        $daily = $data['daily'];

        [$description, $emoji] = self::WEATHER_CODES[$current['weather_code']] ?? ['Unknown', '❓'];

        $sunrise = isset($daily['sunrise'][0]) ? date('H:i', strtotime($daily['sunrise'][0])) : null;
        $sunset = isset($daily['sunset'][0]) ? date('H:i', strtotime($daily['sunset'][0])) : null;

        return [
            'location' => $displayName,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'temperature' => round($current['temperature_2m'], 1),
            'feelsLike' => round($current['apparent_temperature'], 1),
            'description' => $description,
            'conditionEmoji' => $emoji,
            'humidity' => (int) round($current['relative_humidity_2m']),
            'windSpeed' => round($current['wind_speed_10m'], 1),
            'rainfall' => round($current['precipitation'], 1),
            'rainProbability' => (int) ($daily['precipitation_probability_max'][0] ?? 0),
            'uvIndex' => isset($daily['uv_index_max'][0]) ? round($daily['uv_index_max'][0], 1) : null,
            'sunrise' => $sunrise,
            'sunset' => $sunset,
            'forecast' => $this->buildForecast($daily),
        ];
    }

    /**
     * @return array<int, array{day: string, date: string, conditionEmoji: string, description: string, high: float, low: float, rainProbability: int}>
     */
    protected function buildForecast(array $daily): array
    {
        $forecast = [];
        $days = $daily['time'] ?? [];

        foreach ($days as $index => $date) {
            $code = $daily['weather_code'][$index] ?? 0;
            [$description, $emoji] = self::WEATHER_CODES[$code] ?? ['Unknown', '❓'];

            $forecast[] = [
                'day' => date('D', strtotime($date)),
                'date' => $date,
                'conditionEmoji' => $emoji,
                'description' => $description,
                'high' => round($daily['temperature_2m_max'][$index] ?? 0, 1),
                'low' => round($daily['temperature_2m_min'][$index] ?? 0, 1),
                'rainProbability' => (int) ($daily['precipitation_probability_max'][$index] ?? 0),
            ];
        }

        return $forecast;
    }

    /**
     * Short badge-style indicators for the dashboard
     * (e.g. "🌧️ Rain expected", "☀️ High heat warning").
     *
     * @return array<int, array{icon: string, label: string, level: string}>
     */
    public function getWeatherIndicators(array $weatherData): array
    {
        $indicators = [];

        $rainProbability = $weatherData['rainProbability'] ?? 0;
        $temperature = $weatherData['temperature'] ?? null;
        $windSpeed = $weatherData['windSpeed'] ?? 0;
        $rainfall = $weatherData['rainfall'] ?? 0;

        if ($rainProbability >= 50) {
            $indicators[] = ['icon' => '🌧️', 'label' => 'Rain expected', 'level' => 'info'];
        } elseif ($rainProbability <= 15 && $rainfall < 1) {
            $indicators[] = ['icon' => '💧', 'label' => 'Irrigation conditions', 'level' => 'info'];
        }

        if ($temperature !== null && $temperature >= 15 && $temperature <= 28 && $rainProbability < 60) {
            $indicators[] = ['icon' => '🌱', 'label' => 'Good planting conditions', 'level' => 'good'];
        }

        if ($temperature !== null && $temperature >= 32) {
            $indicators[] = ['icon' => '☀️', 'label' => 'High heat warning', 'level' => 'warning'];
        }

        if ($windSpeed >= 30) {
            $indicators[] = ['icon' => '💨', 'label' => 'Strong wind warning', 'level' => 'warning'];
        }

        return $indicators;
    }

    /**
     * Derive alert strings from normalized weather data (used for the
     * error/attention banner, distinct from the badge indicators above).
     *
     * @return string[]
     */
    public function getWeatherAlerts(array $weatherData): array
    {
        $alerts = [];

        if (($weatherData['windSpeed'] ?? 0) >= 40) {
            $alerts[] = 'High winds expected — secure loose equipment and structures.';
        }

        if (($weatherData['rainProbability'] ?? 0) >= 70) {
            $alerts[] = 'Heavy rainfall likely — check drainage and low-lying fields.';
        }

        if (($weatherData['temperature'] ?? null) !== null && $weatherData['temperature'] <= 2) {
            $alerts[] = 'Frost risk — protect sensitive crops overnight.';
        }

        if (($weatherData['temperature'] ?? null) !== null && $weatherData['temperature'] >= 38) {
            $alerts[] = 'Extreme heat expected — increase irrigation and monitor livestock closely.';
        }

        if (($weatherData['uvIndex'] ?? 0) >= 8) {
            $alerts[] = 'Very high UV expected — limit prolonged sun exposure during midday.';
        }

        return $alerts;
    }

    /**
     * Plain-language farming advice based only on the available weather
     * data. These are clearly labelled as recommendations, not guarantees.
     *
     * @return string[]
     */
    public function getFarmingRecommendations(array $weatherData): array
    {
        $recommendations = [];

        $temperature = $weatherData['temperature'] ?? null;
        $rainProbability = $weatherData['rainProbability'] ?? 0;
        $windSpeed = $weatherData['windSpeed'] ?? 0;

        if ($rainProbability >= 60) {
            $recommendations[] = 'Rain is likely. Consider delaying irrigation and monitor field conditions.';
        } elseif ($rainProbability <= 15) {
            $recommendations[] = 'Low rainfall expected. Monitor soil moisture and plan irrigation accordingly.';
        }

        if ($temperature !== null && $temperature >= 32) {
            $recommendations[] = 'High temperatures expected. Check livestock water availability.';
        }

        if ($windSpeed >= 30) {
            $recommendations[] = 'Strong winds expected. Protect young crops and lightweight structures.';
        }

        if (empty($recommendations)) {
            $recommendations[] = 'Moderate conditions today. Suitable for general field activities.';
        }

        return $recommendations;
    }
}
