<?php

namespace App\Experimental\Strategies\RouteBuilding;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * B1 — Sweep (spec.md §4): barrido angular desde el depósito (punto inicial
 * configurable, default 0°) y corte por capacidad de paquetes (ceil(N/flota)).
 *
 * Geométrico: no usa la red vial durante la construcción (cláusula HYP-010-01).
 */
class SweepStrategy implements AssignmentStrategy
{
    public function name(): string
    {
        return 'B1-Sweep';
    }

    public function family(): string
    {
        return 'route_building';
    }

    public function defaultParams(): array
    {
        return config('experimental.strategies.B1-Sweep', [
            'start_angle_deg' => 0.0,
            'direction' => 'clockwise',
        ]);
    }

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $startAngle = (float) ($params['start_angle_deg'] ?? 0.0);
        $direction = $params['direction'] ?? 'clockwise';
        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);

        $depot = $instance->depot;

        // Ángulo (grados) de cada paquete respecto al depósito, normalizado.
        $angles = [];
        foreach ($instance->deliveries as $d) {
            $ang = rad2deg(atan2($d['lat'] - $depot['lat'], $d['lng'] - $depot['lng']));
            $ang -= $startAngle;
            $ang = fmod($ang, 360.0);
            if ($ang < 0) {
                $ang += 360.0;
            }
            $angles[$d['id']] = $ang;
        }

        asort($angles, SORT_NUMERIC);
        $sortedIds = array_keys($angles);
        if ($direction === 'counterclockwise') {
            $sortedIds = array_reverse($sortedIds);
        }

        // Corte por capacidad: cada ruta recibe hasta `capacity` paquetes.
        $result = [];
        foreach ($sortedIds as $k => $id) {
            $route = (string) intdiv($k, $capacity);
            $result['S' . $route][] = $id;
        }

        return $result;
    }
}
