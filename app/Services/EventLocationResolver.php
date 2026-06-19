<?php

namespace App\Services;

class EventLocationResolver
{
    /**
     * @var array<int, array{name: string, country: string, timezone: string, lat: float, lng: float}>
     */
    private const CITIES = [
        ['name' => 'New York', 'country' => 'United States', 'timezone' => 'America/New_York', 'lat' => 40.7128, 'lng' => -74.0060],
        ['name' => 'Los Angeles', 'country' => 'United States', 'timezone' => 'America/Los_Angeles', 'lat' => 34.0522, 'lng' => -118.2437],
        ['name' => 'Chicago', 'country' => 'United States', 'timezone' => 'America/Chicago', 'lat' => 41.8781, 'lng' => -87.6298],
        ['name' => 'Austin', 'country' => 'United States', 'timezone' => 'America/Chicago', 'lat' => 30.2672, 'lng' => -97.7431],
        ['name' => 'San Francisco', 'country' => 'United States', 'timezone' => 'America/Los_Angeles', 'lat' => 37.7749, 'lng' => -122.4194],
        ['name' => 'Seattle', 'country' => 'United States', 'timezone' => 'America/Los_Angeles', 'lat' => 47.6062, 'lng' => -122.3321],
        ['name' => 'Toronto', 'country' => 'Canada', 'timezone' => 'America/Toronto', 'lat' => 43.6532, 'lng' => -79.3832],
        ['name' => 'Vancouver', 'country' => 'Canada', 'timezone' => 'America/Vancouver', 'lat' => 49.2827, 'lng' => -123.1207],
        ['name' => 'Mexico City', 'country' => 'Mexico', 'timezone' => 'America/Mexico_City', 'lat' => 19.4326, 'lng' => -99.1332],
        ['name' => 'London', 'country' => 'United Kingdom', 'timezone' => 'Europe/London', 'lat' => 51.5074, 'lng' => -0.1278],
        ['name' => 'Paris', 'country' => 'France', 'timezone' => 'Europe/Paris', 'lat' => 48.8566, 'lng' => 2.3522],
        ['name' => 'Berlin', 'country' => 'Germany', 'timezone' => 'Europe/Berlin', 'lat' => 52.5200, 'lng' => 13.4050],
        ['name' => 'Madrid', 'country' => 'Spain', 'timezone' => 'Europe/Madrid', 'lat' => 40.4168, 'lng' => -3.7038],
        ['name' => 'Rome', 'country' => 'Italy', 'timezone' => 'Europe/Rome', 'lat' => 41.9028, 'lng' => 12.4964],
        ['name' => 'Amsterdam', 'country' => 'Netherlands', 'timezone' => 'Europe/Amsterdam', 'lat' => 52.3676, 'lng' => 4.9041],
        ['name' => 'Tokyo', 'country' => 'Japan', 'timezone' => 'Asia/Tokyo', 'lat' => 35.6762, 'lng' => 139.6503],
        ['name' => 'Singapore', 'country' => 'Singapore', 'timezone' => 'Asia/Singapore', 'lat' => 1.3521, 'lng' => 103.8198],
        ['name' => 'Sydney', 'country' => 'Australia', 'timezone' => 'Australia/Sydney', 'lat' => -33.8688, 'lng' => 151.2093],
        ['name' => 'Dubai', 'country' => 'United Arab Emirates', 'timezone' => 'Asia/Dubai', 'lat' => 25.2048, 'lng' => 55.2708],
        ['name' => 'Sao Paulo', 'country' => 'Brazil', 'timezone' => 'America/Sao_Paulo', 'lat' => -23.5505, 'lng' => -46.6333],
    ];

    /**
     * @return array{name: string, country: string, timezone: string}
     */
    public function nearest(?float $latitude, ?float $longitude): array
    {
        if ($latitude === null || $longitude === null) {
            return ['name' => 'Online', 'country' => 'Global', 'timezone' => 'UTC'];
        }

        $nearest = self::CITIES[0];
        $nearestDistance = INF;

        foreach (self::CITIES as $city) {
            $distance = (($city['lat'] - $latitude) ** 2) + (($city['lng'] - $longitude) ** 2);

            if ($distance < $nearestDistance) {
                $nearest = $city;
                $nearestDistance = $distance;
            }
        }

        return [
            'name' => $nearest['name'],
            'country' => $nearest['country'],
            'timezone' => $nearest['timezone'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function cityOptions(): array
    {
        return collect(self::CITIES)
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}|null
     */
    public function boundsForCity(?string $city, float $radius = 1.25): ?array
    {
        if ($city === null || $city === '') {
            return null;
        }

        $match = collect(self::CITIES)->first(
            fn (array $candidate) => strcasecmp($candidate['name'], $city) === 0,
        );

        if (! $match) {
            return null;
        }

        return [
            'min_lat' => $match['lat'] - $radius,
            'max_lat' => $match['lat'] + $radius,
            'min_lng' => $match['lng'] - $radius,
            'max_lng' => $match['lng'] + $radius,
        ];
    }
}
