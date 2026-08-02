<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class OsrmClient
{
    const OSRM_OK = 'Ok';
    const OSRM_NO_ROUTE = 'NoRoute';
    const OSRM_NO_SEGMENT = 'NoSegment';

    private Client $http;

    public function __construct(private string $baseUrl = 'http://osrm:5000')
    {
        $this->http = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 10.0,
            'connect_timeout' => 5.0,
        ]);
    }

    public function route(float $lng1, float $lat1, float $lng2, float $lat2): array
    {
        $url = sprintf(
            '/route/v1/driving/%s,%s;%s,%s?overview=full&steps=false&alternatives=false&geometries=geojson',
            $lng1, $lat1, $lng2, $lat2
        );

        try {
            $response = $this->http->get($url);
            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['code'])) {
                return [
                    'distance_km' => null,
                    'duration_min' => null,
                    'geometry' => null,
                    'code' => 'UnknownResponse',
                ];
            }

            if ($data['code'] !== self::OSRM_OK) {
                return [
                    'distance_km' => null,
                    'duration_min' => null,
                    'geometry' => null,
                    'code' => $data['code'],
                ];
            }

            if (empty($data['routes'])) {
                return [
                    'distance_km' => null,
                    'duration_min' => null,
                    'geometry' => null,
                    'code' => 'NoRoutesFound',
                ];
            }

            $route = $data['routes'][0];
            $geometry = $route['geometry']['coordinates'] ?? null;
            $decodedGeometry = null;

            if ($geometry !== null) {
                $decodedGeometry = array_map(
                    fn($coord) => [(float) $coord[1], (float) $coord[0]],
                    $geometry
                );
            }

            return [
                'distance_km' => $route['distance'] / 1000,
                'duration_min' => $route['duration'] / 60,
                'geometry' => $decodedGeometry,
                'code' => self::OSRM_OK,
            ];
        } catch (GuzzleException $e) {
            return [
                'distance_km' => null,
                'duration_min' => null,
                'geometry' => null,
                'code' => 'ConnectionError',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Proyección de un punto sobre la red vial (`/nearest`).
     * Devuelve la coordenada vial más cercana y la distancia de proyección en metros.
     *
     * @return array{lat:float, lng:float, distance_m:float|null, code:string}
     */
    public function nearest(float $lng, float $lat): array
    {
        $url = sprintf('/nearest/v1/driving/%.7f,%.7f', $lng, $lat);

        try {
            $response = $this->http->get($url);
            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['code']) || $data['code'] !== self::OSRM_OK || empty($data['waypoints'])) {
                return [
                    'lat' => $lat,
                    'lng' => $lng,
                    'distance_m' => null,
                    'code' => $data['code'] ?? 'UnknownResponse',
                ];
            }

            $waypoint = $data['waypoints'][0];

            return [
                'lat' => (float) $waypoint['location'][1],
                'lng' => (float) $waypoint['location'][0],
                'distance_m' => isset($waypoint['distance']) ? (float) $waypoint['distance'] : null,
                'code' => self::OSRM_OK,
            ];
        } catch (GuzzleException $e) {
            return [
                'lat' => $lat,
                'lng' => $lng,
                'distance_m' => null,
                'code' => 'ConnectionError',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Matriz de distancias/duraciones entre N coordenadas (batch `table`).
     * `sources`/`destinations` (opcionales) son índices 0-based sobre coordinates.
     *
     * @param array<array{float,float}> $coordinates pares [lng, lat]
     * @param array<int,int>|null       $sources
     * @param array<int,int>|null       $destinations
     * @return array{distances_km: array<array<float|null>>, durations_min: array<array<float|null>>, code: string}
     */
    public function table(array $coordinates, ?array $sources = null, ?array $destinations = null): array
    {
        $coords = implode(';', array_map(fn($c) => sprintf('%.7f,%.7f', $c[0], $c[1]), $coordinates));

        $url = '/table/v1/driving/' . $coords;
        $params = [
            'annotations' => 'distance,duration',
        ];
        if ($sources !== null) {
            $params['sources'] = implode(';', $sources);
        }
        if ($destinations !== null) {
            $params['destinations'] = implode(';', $destinations);
        }
        if ($params !== []) {
            $url .= '?' . http_build_query($params);
        }

        try {
            $response = $this->http->get($url);
            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['code']) || $data['code'] !== self::OSRM_OK) {
                return [
                    'distances_km' => [],
                    'durations_min' => [],
                    'code' => $data['code'] ?? 'UnknownResponse',
                ];
            }

            $distancesKm = [];
            $durationsMin = [];
            foreach ($data['distances'] ?? [] as $row) {
                $distancesKm[] = array_map(
                    fn($v) => $v === null ? null : (float) $v / 1000,
                    $row
                );
            }
            foreach ($data['durations'] ?? [] as $row) {
                $durationsMin[] = array_map(
                    fn($v) => $v === null ? null : (float) $v / 60,
                    $row
                );
            }

            return [
                'distances_km' => $distancesKm,
                'durations_min' => $durationsMin,
                'code' => self::OSRM_OK,
            ];
        } catch (GuzzleException $e) {
            return [
                'distances_km' => [],
                'durations_min' => [],
                'code' => 'ConnectionError',
                'error' => $e->getMessage(),
            ];
        }
    }
}
