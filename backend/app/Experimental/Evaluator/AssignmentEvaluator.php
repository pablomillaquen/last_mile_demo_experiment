<?php

namespace App\Experimental\Evaluator;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Sequencer\NeutralTourSequencer;

/**
 * Evaluador de asignaciones experimentales.
 * M-1..M-6 reutilizan las definiciones de SPEC-003 (MetricsCalculatorService).
 * M-7..M-11 son nuevas de SPEC-010.
 */
class AssignmentEvaluator
{
    public function __construct(private NeutralTourSequencer $sequencer) {}

    public function evaluate(Instance $instance, DistanceMatrix $distances, array $assignment, array $sequenced, string $family): array
    {
        $routes = array_keys($assignment);
        $routeCount = count($routes);

        $perRoute = [];
        foreach ($routes as $routeId) {
            $ids = $assignment[$routeId];
            $perRoute[$routeId] = $this->routeMetrics($instance, $distances, $ids, $sequenced[(string) $routeId] ?? null);
        }

        $m1 = $this->meanClusterRadius($perRoute);
        $m2 = $this->minInterClusterDistance($perRoute, $distances);
        $m3 = $this->balanceIndex($perRoute);
        $m4 = $this->meanDistanceToCentroid($perRoute);
        $m5 = $this->meanDistanceToWarehouse($perRoute);
        $m6 = $this->operationalPenalty($instance, $perRoute, $distances);

        [$m7, $m8, $m9] = $this->timeMetrics($perRoute);
        $m10 = $this->compactness($perRoute, $distances);

        return [
            'M-1' => round($m1, 4),
            'M-2' => round($m2, 4),
            'M-3' => round($m3, 4),
            'M-4' => round($m4, 4),
            'M-5' => round($m5, 4),
            'M-6' => round($m6, 4),
            'M-7' => round($m7, 4),
            'M-8' => round($m8, 4),
            'M-9' => round($m9, 4),
            'M-10' => round($m10, 4),
        ];
    }

    private function routeMetrics(Instance $instance, DistanceMatrix $distances, array $deliveryIds, ?array $sequencedRoute): array
    {
        $count = count($deliveryIds);
        if ($count === 0) {
            return ['count' => 0];
        }

        $points = array_map(fn($id) => $distances->points[$distances->pointIndexOf($id)], $deliveryIds);
        $centroid = $this->centroid($points);

        $distsToCentroid = [];
        $distsToWarehouse = [];
        $distsToMedoid = [];
        $pointIndices = [];
        foreach ($deliveryIds as $id) {
            $idx = $distances->pointIndexOf($id);
            $pointIndices[] = $idx;
            $distsToWarehouse[] = $distances->distanceKm($distances->depotIndex(), $idx);
        }

        $medoidIdx = $this->medoidIndex($pointIndices, $distances);

        foreach ($pointIndices as $idx) {
            $p = $distances->points[$idx];
            // M-1/M-4: distancia geodésica desde el centroide aritmético real
            // (misma definición que SPEC-003 MetricsCalculatorService).
            $distsToCentroid[] = DistanceMatrix::haversine(
                $centroid['lat'], $centroid['lng'], $p['lat'], $p['lng']
            );
            $distsToMedoid[] = $distances->distanceKm($idx, $medoidIdx);
        }

        $tourDistance = $sequencedRoute['distance_km'] ?? null;
        $tourDuration = $sequencedRoute['duration_min'] ?? null;

        return [
            'count' => $count,
            'delivery_ids' => $deliveryIds,
            'centroid' => $centroid,
            'cluster_radius_km' => max($distsToCentroid),
            'avg_distance_to_centroid_km' => array_sum($distsToCentroid) / $count,
            'avg_distance_to_medoid_km' => array_sum($distsToMedoid) / $count,
            'avg_distance_to_warehouse_km' => array_sum($distsToWarehouse) / $count,
            'max_distance_to_warehouse_km' => max($distsToWarehouse),
            'tour_distance_km' => $tourDistance,
            'tour_duration_min' => $tourDuration,
        ];
    }

    /**
     * Medoid de un conjunto de índices: el punto que minimiza la distancia
     * acumulada a los demás (definición matemática estándar en matrices de
     * distancias arbitrarias). D022.
     *
     * @param array<int,int> $indices
     */
    private function medoidIndex(array $indices, DistanceMatrix $distances): int
    {
        $bestIdx = $indices[0];
        $bestSum = PHP_FLOAT_MAX;

        foreach ($indices as $candidate) {
            $sum = 0.0;
            foreach ($indices as $other) {
                $sum += $distances->distanceKm($candidate, $other);
            }
            if ($sum < $bestSum) {
                $bestSum = $sum;
                $bestIdx = $candidate;
            }
        }

        return $bestIdx;
    }

    private function centroid(array $points): array
    {
        $lat = array_sum(array_column($points, 'lat')) / count($points);
        $lng = array_sum(array_column($points, 'lng')) / count($points);

        return ['lat' => $lat, 'lng' => $lng];
    }

    private function meanClusterRadius(array $perRoute): float
    {
        $withData = array_filter($perRoute, fn($r) => ($r['count'] ?? 0) > 0);
        if (empty($withData)) {
            return 0.0;
        }

        return array_sum(array_column($withData, 'cluster_radius_km')) / count($withData);
    }

    private function minInterClusterDistance(array $perRoute, DistanceMatrix $distances): float
    {
        $routes = array_filter($perRoute, fn($r) => ($r['count'] ?? 0) > 0);
        $keys = array_keys($routes);
        $min = PHP_FLOAT_MAX;

        for ($i = 0; $i < count($keys); $i++) {
            for ($j = $i + 1; $j < count($keys); $j++) {
                $d = DistanceMatrix::haversine(
                    $routes[$keys[$i]]['centroid']['lat'],
                    $routes[$keys[$i]]['centroid']['lng'],
                    $routes[$keys[$j]]['centroid']['lat'],
                    $routes[$keys[$j]]['centroid']['lng']
                );
                if ($d < $min) {
                    $min = $d;
                }
            }
        }

        return $min === PHP_FLOAT_MAX ? 0.0 : $min;
    }

    private function balanceIndex(array $perRoute): float
    {
        $counts = array_map(fn($r) => $r['count'] ?? 0, $perRoute);
        $max = max($counts);
        $min = min($counts);

        return $min > 0 ? $max / $min : 0.0;
    }

    private function meanDistanceToCentroid(array $perRoute): float
    {
        $total = 0.0;
        $count = 0;
        foreach ($perRoute as $r) {
            if (($r['count'] ?? 0) === 0) {
                continue;
            }
            $total += $r['avg_distance_to_centroid_km'] * $r['count'];
            $count += $r['count'];
        }

        return $count > 0 ? $total / $count : 0.0;
    }

    private function meanDistanceToWarehouse(array $perRoute): float
    {
        $total = 0.0;
        $count = 0;
        foreach ($perRoute as $r) {
            if (($r['count'] ?? 0) === 0) {
                continue;
            }
            $total += $r['avg_distance_to_warehouse_km'] * $r['count'];
            $count += $r['count'];
        }

        return $count > 0 ? $total / $count : 0.0;
    }

    /**
     * Penalización operacional (SPEC-003, RF-17): suma de ratios de entregas
     * dentro del umbral cuyo centroide de ruta queda lejos del depósito.
     * Replica AnomalyDetector::detect + calculateOperationalPenalty.
     */
    private function operationalPenalty(Instance $instance, array $perRoute, DistanceMatrix $distances): float
    {
        $threshold = 1.0;
        $ratio = 2.0;
        $total = 0.0;

        foreach ($instance->deliveries as $d) {
            $idx = $distances->pointIndexOf($d['id']);
            $distToWarehouse = $distances->distanceKm($distances->depotIndex(), $idx);
            if ($distToWarehouse > $threshold || $distToWarehouse <= 0) {
                continue;
            }

            $routeOfDelivery = $this->routeOfDelivery($instance, $perRoute, $d['id']);
            if ($routeOfDelivery === null) {
                continue;
            }
            $rm = $perRoute[$routeOfDelivery];
            if (($rm['count'] ?? 0) === 0) {
                continue;
            }
            $centroidToWarehouse = DistanceMatrix::haversine(
                $rm['centroid']['lat'], $rm['centroid']['lng'],
                $instance->depot['lat'], $instance->depot['lng']
            );
            if ($centroidToWarehouse <= 0) {
                continue;
            }
            $currentRatio = $centroidToWarehouse / $distToWarehouse;
            if ($currentRatio >= $ratio) {
                $total += $currentRatio;
            }
        }

        return $total;
    }

    private function routeOfDelivery(Instance $instance, array $perRoute, int $deliveryId): ?string
    {
        foreach ($perRoute as $routeId => $rm) {
            if (isset($rm['delivery_ids']) && in_array($deliveryId, $rm['delivery_ids'], true)) {
                return $routeId;
            }
        }

        return null;
    }

    /**
     * M-7 balance en tiempo (coef. de variación del tiempo estimado por ruta,
     * sobre el tour del secuenciador neutro). M-8 factibilidad: proporción de
     * rutas con tiempo estimado ≤ presupuesto diario. M-9 costo vial total del
     * tour resultante (suma de arcos viales del secuenciador neutro).
     */
    private function timeMetrics(array $perRoute): array
    {
        $budgetMin = 480; // presupuesto diario configurable (S3)

        $durations = [];
        $feasible = 0;
        $totalRouteCount = 0;
        $totalTourDistance = 0.0;

        foreach ($perRoute as $r) {
            if (($r['count'] ?? 0) === 0) {
                continue;
            }
            $totalRouteCount++;
            if ($r['tour_duration_min'] !== null) {
                $durations[] = $r['tour_duration_min'];
                if ($r['tour_duration_min'] <= $budgetMin) {
                    $feasible++;
                }
            }
            if ($r['tour_distance_km'] !== null) {
                $totalTourDistance += $r['tour_distance_km'];
            }
        }

        $m7 = 0.0;
        if (!empty($durations)) {
            $mean = array_sum($durations) / count($durations);
            $variance = 0.0;
            foreach ($durations as $d) {
                $variance += ($d - $mean) ** 2;
            }
            $variance /= count($durations);
            $m7 = $mean > 0 ? sqrt($variance) / $mean : 0.0;
        }

        $m8 = $totalRouteCount > 0 ? $feasible / $totalRouteCount : 0.0;

        return [$m7, $m8, $totalTourDistance];
    }

    /**
     * M-10 compacidad intra-cluster (D022): media de la distancia intra-cluster
     * de cada paquete a su **medoid** de ruta (existe en cualquier matriz de
     * distancias, es reproducible y es estándar en clustering no euclidiano).
     * Se calcula sobre la matriz de distancias activa (vial si está disponible).
     */
    private function compactness(array $perRoute, DistanceMatrix $distances): float
    {
        $total = 0.0;
        $count = 0;
        foreach ($perRoute as $r) {
            if (($r['count'] ?? 0) === 0) {
                continue;
            }
            $total += $r['avg_distance_to_medoid_km'] * $r['count'];
            $count += $r['count'];
        }

        return $count > 0 ? $total / $count : 0.0;
    }
}
