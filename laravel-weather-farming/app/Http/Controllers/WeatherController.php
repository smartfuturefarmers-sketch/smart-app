<?php

namespace App\Http\Controllers;

use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class WeatherController extends Controller
{
    public function __construct(
        protected WeatherService $weatherService,
        protected GeocodingService $geocodingService,
    ) {
    }

    /**
     * Show the main page.
     */
    public function index(): View
    {
        return view('weather.index');
    }

    /**
     * Look up weather + recommendations for a manually-entered location.
     * Called from public/js/app.js via fetch().
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
        ]);

        try {
            $weatherData = $this->weatherService->getWeatherByLocationName(
                $validated['location'],
                $this->geocodingService,
            );

            return $this->weatherResponse($weatherData);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Look up weather from browser GPS coordinates: reverse-geocode the
     * coordinates to a place name, then fetch weather for that location.
     * Called from public/js/app.js after a successful getCurrentPosition().
     */
    public function gpsLookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric'],
        ]);

        try {
            $place = $this->geocodingService->reverseGeocode(
                $validated['latitude'],
                $validated['longitude'],
            );

            $weatherData = $this->weatherService->getWeatherByCoordinates(
                $validated['latitude'],
                $validated['longitude'],
                $place['displayName'],
            );

            return $this->weatherResponse($weatherData, [
                'accuracy' => isset($validated['accuracy']) ? round($validated['accuracy']) : null,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Shared response shape for both the manual and GPS lookup endpoints.
     */
    protected function weatherResponse(array $weatherData, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'weather' => $weatherData,
            'indicators' => $this->weatherService->getWeatherIndicators($weatherData),
            'alerts' => $this->weatherService->getWeatherAlerts($weatherData),
            'recommendations' => $this->weatherService->getFarmingRecommendations($weatherData),
        ], $extra));
    }
}
