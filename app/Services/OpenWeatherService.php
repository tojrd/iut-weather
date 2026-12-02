<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenWeatherService
{
    private string $apiKey;

    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.openweather.key');
        $this->baseUrl = rtrim((string) config('services.openweather.base_url', 'https://api.openweathermap.org'), '/');
    }

    /**
     * Retrieve geographic coordinates for a given city name.
     *
     * @return array{name: string, lat: float, lon: float, country: string, state?: string}|null
     *
     * @throws RequestException
     */
    public function getCoordinates(string $city): ?array
    {
        $normalizedCity = mb_strtolower(trim($city));
        $cacheKey = "openweather.geo.{$normalizedCity}";

        // City coordinates rarely change, so we can cache them for 24 hours
        return Cache::remember($cacheKey, now()->addDay(), function () use ($city) {
            $response = Http::baseUrl($this->baseUrl)
                ->timeout(10)
                ->get('/geo/1.0/direct', [
                    'q' => $city,
                    'limit' => 1,
                    'appid' => $this->apiKey,
                ])
                ->throw();

            $results = $response->json();

            if (empty($results) || ! isset($results[0])) {
                return null;
            }

            return $results[0];
        });
    }

    /**
     * Retrieve current weather data for given coordinates.
     *
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function getCurrentWeather(float $lat, float $lon): array
    {
        $cacheKey = sprintf('openweather.weather.%.4f.%.4f', $lat, $lon);

        // Cache current weather for 15 minutes
        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($lat, $lon) {
            return Http::baseUrl($this->baseUrl)
                ->timeout(10)
                ->get('/data/2.5/weather', [
                    'lat' => $lat,
                    'lon' => $lon,
                    'units' => 'metric',
                    'appid' => $this->apiKey,
                ])
                ->throw()
                ->json();
        });
    }

    /**
     * Retrieve 5-day / 3-hour weather forecast for given coordinates.
     *
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function getForecast(float $lat, float $lon): array
    {
        $cacheKey = sprintf('openweather.forecast.%.4f.%.4f', $lat, $lon);

        // Cache forecast for 30 minutes
        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($lat, $lon) {
            return Http::baseUrl($this->baseUrl)
                ->timeout(10)
                ->get('/data/2.5/forecast', [
                    'lat' => $lat,
                    'lon' => $lon,
                    'units' => 'metric',
                    'appid' => $this->apiKey,
                ])
                ->throw()
                ->json();
        });
    }
}