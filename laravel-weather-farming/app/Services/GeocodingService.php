<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

/**
 * GeocodingService
 *
 * Converts a place name into coordinates (forward geocoding, used by the
 * manual "Enter Location" search) and converts GPS coordinates into a
 * human-readable place name (reverse geocoding, used by "Use My Location").
 *
 * Uses two free, no-API-key services:
 *  - Open-Meteo Geocoding API for forward geocoding (name -> lat/lon)
 *  - OpenStreetMap Nominatim for reverse geocoding (lat/lon -> place name)
 *
 * If you later switch to a paid geocoding provider, add its base URL/key to
 * config/services.php (see the 'geocoding' block) and swap the
 * implementation inside the two public methods below — callers don't need
 * to change.
 */
class GeocodingService
{
    protected Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 8,
            'connect_timeout' => 5,
            'headers' => [
                // Nominatim's usage policy requires a descriptive User-Agent.
                'User-Agent' => 'SmartFutureFarmers/1.0 (weather feature; contact: support@smartfuturefarmers.example)',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Forward geocode a free-text location into coordinates + a display name.
     *
     * @return array{latitude: float, longitude: float, displayName: string}
     *
     * @throws Exception
     */
    public function geocodeLocationName(string $query): array
    {
        $query = trim($query);

        if ($query === '') {
            throw new Exception('Please enter a location to search for.');
        }

        try {
            $response = $this->client->get('https://geocoding-api.open-meteo.com/v1/search', [
                'query' => [
                    'name' => $query,
                    'count' => 1,
                    'language' => 'en',
                    'format' => 'json',
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
        } catch (GuzzleException $e) {
            Log::warning('Geocoding lookup failed', ['query' => $query, 'error' => $e->getMessage()]);

            throw new Exception('We could not reach the location search service. Please try again shortly.');
        }

        $result = $data['results'][0] ?? null;

        if (! $result) {
            throw new Exception("We couldn't find \"{$query}\". Try a nearby town, or include the province/country.");
        }

        return [
            'latitude' => (float) $result['latitude'],
            'longitude' => (float) $result['longitude'],
            'displayName' => $this->formatDisplayName(
                $result['name'] ?? $query,
                $result['admin1'] ?? null,
                $result['country'] ?? null,
            ),
        ];
    }

    /**
     * Reverse geocode GPS coordinates into a human-readable place name.
     *
     * @return array{displayName: string, town: ?string, province: ?string, country: ?string}
     *
     * @throws Exception
     */
    public function reverseGeocode(float $latitude, float $longitude): array
    {
        $this->assertValidCoordinates($latitude, $longitude);

        try {
            $response = $this->client->get('https://nominatim.openstreetmap.org/reverse', [
                'query' => [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'format' => 'jsonv2',
                    'zoom' => 10, // town/city level, not exact address
                    'addressdetails' => 1,
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
        } catch (GuzzleException $e) {
            Log::warning('Reverse geocoding failed', [
                'lat' => $latitude,
                'lon' => $longitude,
                'error' => $e->getMessage(),
            ]);

            throw new Exception('We could not determine your location name. Please search for your location manually.');
        }

        $address = $data['address'] ?? null;

        if (! $address) {
            throw new Exception('We could not determine your location name. Please search for your location manually.');
        }

        $town = $address['town']
            ?? $address['city']
            ?? $address['village']
            ?? $address['municipality']
            ?? $address['county']
            ?? null;

        $province = $address['state'] ?? $address['province'] ?? null;
        $country = $address['country'] ?? null;

        return [
            'displayName' => $this->formatDisplayName($town, $province, $country),
            'town' => $town,
            'province' => $province,
            'country' => $country,
        ];
    }

    /**
     * Build a "Town, Province, Country" style label, skipping empty parts.
     */
    protected function formatDisplayName(?string $town, ?string $province, ?string $country): string
    {
        $parts = array_filter([$town, $province, $country], fn ($part) => filled($part));

        return $parts ? implode(', ', $parts) : 'Unknown location';
    }

    /**
     * @throws Exception
     */
    protected function assertValidCoordinates(float $latitude, float $longitude): void
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new Exception('The location coordinates received were invalid.');
        }
    }
}
