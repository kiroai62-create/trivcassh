<?php

namespace App\Services\Tools;

/**
 * City / airport lookup backed by config/places.php.
 */
class Places
{
    /** @return array{name:string,iata:string,lat:float,lon:float,country:string}|null */
    public function find(?string $query): ?array
    {
        $q = trim((string) $query);
        if ($q === '') {
            return null;
        }
        $cities = (array) config('places.cities', []);

        // Exact IATA code (e.g. "DEL").
        if (preg_match('/^[A-Za-z]{3}$/', $q)) {
            foreach ($cities as $name => [$iata, $lat, $lon, $country]) {
                if (strcasecmp($iata, $q) === 0) {
                    return compact('name', 'iata', 'lat', 'lon', 'country');
                }
            }
        }
        // Case-insensitive city name, also matching "Goa, India" style input.
        $needle = mb_strtolower(trim(explode(',', $q)[0]));
        foreach ($cities as $name => [$iata, $lat, $lon, $country]) {
            if (mb_strtolower($name) === $needle) {
                return compact('name', 'iata', 'lat', 'lon', 'country');
            }
        }

        return null;
    }

    public function iata(?string $query): ?string
    {
        return $this->find($query)['iata'] ?? null;
    }

    /** Great-circle distance in km. */
    public function distanceKm(array $a, array $b): float
    {
        $r = 6371.0;
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLon = deg2rad($b['lon'] - $a['lon']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($h)));
    }
}
