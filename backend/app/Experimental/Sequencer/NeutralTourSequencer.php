<?php

namespace App\Experimental\Sequencer;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\TourSequencer;
use App\Experimental\Distances\DistanceMatrix;

/**
 * Secuenciador neutro fijo (spec.md RF-4, S1): nearest-neighbor desde el depósito.
 * NO pretende aproximar la solución óptima del TSP: es simple, determinista
 * e idéntico para todas las estrategias. Su suboptimalidad es uniforme.
 *
 * SPEC-011: pasa a denominarse formalmente BL-S (Baseline Sequencer) y
 * implementa el contrato TourSequencer (T006).
 */
class NeutralTourSequencer implements TourSequencer
{
    public function __construct(array $params = []) {}

    public function name(): string
    {
        return 'BL-S';
    }

    public function method(): string
    {
        return 'neutral';
    }

    public function defaultParams(): array
    {
        return [];
    }

    /**
     * @param array<string, array<int, int>> $assignment route_id => [delivery_id]
     * @return array<string, array{route_id:string, tour:array<int,int>, distance_km:float, duration_min:?float}>
     */
    public function sequence(Instance $instance, DistanceMatrix $distances, array $assignment): array
    {
        $result = [];

        foreach ($assignment as $routeId => $deliveryIds) {
            $tour = $this->nearestNeighborTour($instance, $distances, $deliveryIds);
            [$distance, $duration] = TourCost::of($distances, $tour);
            $result[(string) $routeId] = [
                'route_id' => (string) $routeId,
                'tour' => $tour,
                'distance_km' => $distance,
                'duration_min' => $duration,
            ];
        }

        return $result;
    }

    /**
     * @param array<int, int> $deliveryIds
     * @return array<int, int> índices [depot, d1, d2, ..., dn, depot]
     */
    private function nearestNeighborTour(Instance $instance, DistanceMatrix $distances, array $deliveryIds): array
    {
        $indices = array_map(fn ($id) => $distances->pointIndexOf($id), $deliveryIds);
        $depot = $distances->depotIndex();

        $tour = [$depot];
        $remaining = $indices;
        $current = $depot;

        while (!empty($remaining)) {
            $bestIdx = null;
            $bestDist = PHP_FLOAT_MAX;
            foreach ($remaining as $k => $idx) {
                $d = $distances->distanceKm($current, $idx);
                if ($d < $bestDist || ($d === $bestDist && $idx < ($remaining[$bestIdx] ?? PHP_INT_MAX))) {
                    $bestDist = $d;
                    $bestIdx = $k;
                }
            }
            $current = $remaining[$bestIdx];
            $tour[] = $current;
            unset($remaining[$bestIdx]);
        }

        $tour[] = $depot;

        return $tour;
    }
}
