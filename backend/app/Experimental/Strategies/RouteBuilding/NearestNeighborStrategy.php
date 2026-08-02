<?php

namespace App\Experimental\Strategies\RouteBuilding;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * B3 — Nearest Neighbor (spec.md §4): construcción ruta a ruta insertando el
 * paquete más cercano al último punto de la ruta activa, hasta capacidad.
 *
 * Geométrico: usa la matriz activa (vial si disponible) para el "más cercano",
 * pero sin construcción orientada a ahorro vial.
 */
class NearestNeighborStrategy implements AssignmentStrategy
{
    public function name(): string
    {
        return 'B3-NearestNeighbor';
    }

    public function family(): string
    {
        return 'route_building';
    }

    public function defaultParams(): array
    {
        return config('experimental.strategies.B3-NearestNeighbor', [
            'insertion_rule' => 'nearest_to_last',
        ]);
    }

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);
        $remaining = $instance->ids();
        $depot = $distances->depotIndex();

        $result = [];
        $route = 0;
        $depotIdx = $depot;

        while (!empty($remaining)) {
            $routeIds = [];
            $currentIdx = $depotIdx;
            $load = 0;

            while ($load < $capacity && !empty($remaining)) {
                $best = null;
                $bestIdx = null;
                $bestDist = PHP_FLOAT_MAX;
                foreach ($remaining as $k => $id) {
                    $idx = $distances->pointIndexOf($id);
                    $d = $distances->distanceKm($currentIdx, $idx);
                    if ($d < $bestDist || ($d === $bestDist && $idx < ($bestIdx ?? PHP_INT_MAX))) {
                        $bestDist = $d;
                        $best = $k;
                        $bestIdx = $idx;
                    }
                }
                $routeIds[] = $remaining[$best];
                $currentIdx = $bestIdx;
                $load++;
                unset($remaining[$best]);
            }

            $result['NN' . $route] = $routeIds;
            $route++;
        }

        return $result;
    }
}
