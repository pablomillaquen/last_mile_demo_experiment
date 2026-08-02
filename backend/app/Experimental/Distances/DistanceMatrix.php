<?php

namespace App\Experimental\Distances;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;

/**
 * Matriz de distancias viales/geodésicas (km) y duraciones (min) entre
 * depósito y paquetes de una instancia. Índice 0 = depósito.
 */
class DistanceMatrix
{
    /** @var array<int, array{id:int, lat:float, lng:float}> puntos; índice 0 = depósito */
    public readonly array $points;

    /** @var array<int, array<int, float>> distances[i][j] en km */
    public readonly array $distances;

    /** @var array<int, array<int, float|null>> durations[i][j] en min (null si no disponible) */
    public readonly array $durations;

    public readonly string $mode;

    /** @var array{mean_m: float, median_m: float, max_m: float, p95_m: float, projected_ratio: float}|null stats M-12 (solo modo vial, D023) */
    public readonly ?array $projection;

    public function __construct(array $points, array $distances, array $durations, string $mode, ?array $projection = null)
    {
        $this->points = $points;
        $this->distances = $distances;
        $this->durations = $durations;
        $this->mode = $mode;
        $this->projection = $projection;
    }

    public static function geodesic(Instance $instance): self
    {
        $points = [['id' => 0, 'lat' => $instance->depot['lat'], 'lng' => $instance->depot['lng']]];
        foreach ($instance->deliveries as $d) {
            $points[] = ['id' => $d['id'], 'lat' => $d['lat'], 'lng' => $d['lng']];
        }

        $n = count($points);
        $distances = [];
        $durations = [];
        for ($i = 0; $i < $n; $i++) {
            $distances[$i] = [];
            $durations[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $distances[$i][$j] = $i === $j ? 0.0 : self::haversine($points[$i]['lat'], $points[$i]['lng'], $points[$j]['lat'], $points[$j]['lng']);
                $durations[$i][$j] = null;
            }
        }

        return new self($points, $distances, $durations, 'geodesic');
    }

    public function size(): int
    {
        return count($this->points);
    }

    public function depotIndex(): int
    {
        return 0;
    }

    public function pointIndexOf(int $deliveryId): int
    {
        foreach ($this->points as $i => $p) {
            if ($p['id'] === $deliveryId) {
                return $i;
            }
        }
        throw new \InvalidArgumentException("Paquete $deliveryId no está en la instancia.");
    }

    public function idAt(int $index): int
    {
        return $this->points[$index]['id'];
    }

    public function distanceKm(int $i, int $j): float
    {
        return $this->distances[$i][$j];
    }

    public function durationMin(int $i, int $j): ?float
    {
        return $this->durations[$i][$j] ?? null;
    }

    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earth * asin(sqrt($a));
    }

    public static function fleet(): int
    {
        return FrozenBenchmark::FLEET_SIZE;
    }
}
