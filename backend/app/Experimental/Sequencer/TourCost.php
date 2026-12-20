<?php

namespace App\Experimental\Sequencer;

use App\Experimental\Distances\DistanceMatrix;

/**
 * Cálculo de costo (distancia y duración) de un tour secuenciado. Compartido
 * por el secuenciador neutro y los secuenciadores optimizados para que M-9 y
 * M-7 se midan con la misma definición (SPEC-011, CA-1).
 */
final class TourCost
{
    /**
     * @param array<int, int> $tour índices [depot, d1, ..., dn, depot]
     * @return array{0: float, 1: float|null} [distance_km, duration_min]
     */
    public static function of(DistanceMatrix $distances, array $tour): array
    {
        $totalDistance = 0.0;
        $totalDuration = 0.0;
        $hasDuration = true;

        for ($i = 0; $i < count($tour) - 1; $i++) {
            $totalDistance += $distances->distanceKm($tour[$i], $tour[$i + 1]);
            $duration = $distances->durationMin($tour[$i], $tour[$i + 1]);
            if ($duration === null) {
                $hasDuration = false;
            } else {
                $totalDuration += $duration;
            }
        }

        return [$totalDistance, $hasDuration ? $totalDuration : null];
    }
}
