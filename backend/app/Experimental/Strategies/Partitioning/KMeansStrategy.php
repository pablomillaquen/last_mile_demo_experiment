<?php

namespace App\Experimental\Strategies\Partitioning;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\SeededRandom;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * A1 — K-Means (K = flota), inicialización k-means++ determinista (D002).
 *
 * Trabaja sobre coordenadas geográficas (lat/lng) y asigna cada paquete al
 * centroide más cercano; produce K clusters. No considera vial durante la
 * construcción (geométrico), al igual que Sweep y Nearest Neighbor (HYP-010-01).
 */
class KMeansStrategy implements AssignmentStrategy
{
    public function name(): string
    {
        return 'A1-KMeans';
    }

    public function family(): string
    {
        return 'partitioning';
    }

    public function defaultParams(): array
    {
        return config('experimental.strategies.A1-KMeans', [
            'k' => FrozenBenchmark::FLEET_SIZE,
            'init' => 'kmeans++',
            'max_iterations' => 100,
            'tolerance' => 0.001,
            'seed' => 0,
            'repetitions' => 1,
        ]);
    }

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $k = (int) ($params['k'] ?? FrozenBenchmark::FLEET_SIZE);
        $maxIterations = (int) ($params['max_iterations'] ?? 100);
        $tolerance = (float) ($params['tolerance'] ?? 0.001);
        $seed = (int) ($params['seed'] ?? 0);
        $repetitions = max(1, (int) ($params['repetitions'] ?? 1));

        $points = array_map(fn($d) => ['lat' => $d['lat'], 'lng' => $d['lng']], $instance->deliveries);
        $deliveryIds = $instance->ids();

        $best = null;
        $bestInertia = PHP_FLOAT_MAX;

        for ($r = 0; $r < $repetitions; $r++) {
            [$centers, $labels] = $this->kmeans($points, $k, $seed + $r, $maxIterations, $tolerance);
            $inertia = $this->inertia($points, $centers, $labels);
            if ($inertia < $bestInertia) {
                $bestInertia = $inertia;
                $best = $labels;
            }
        }

        $result = [];
        for ($i = 0; $i < count($deliveryIds); $i++) {
            $result['K' . $best[$i]][] = $deliveryIds[$i];
        }

        // Vaciar rutas que quedaron sin paquetes (k puede quedar parcialmente vacío).
        return array_filter($result, fn($route) => $route !== []);
    }

    /**
     * K-Means con inicialización k-means++ determinista.
     *
     * @param array<array{lat:float,lng:float}> $points
     * @return array{0:array<array{lat:float,lng:float}>, 1:array<int>}
     */
    private function kmeans(array $points, int $k, int $seed, int $maxIterations, float $tolerance): array
    {
        $rng = new SeededRandom($seed);
        $n = count($points);
        $k = min($k, $n);

        // k-means++: primer centro al azar (determinista), resto por distancia².
        $centers = [];
        $first = $rng->intBetween(0, $n - 1);
        $centers[] = $points[$first];
        while (count($centers) < $k) {
            $d2 = [];
            foreach ($points as $p) {
                $min = PHP_FLOAT_MAX;
                foreach ($centers as $c) {
                    $d = $this->sqDist($p, $c);
                    if ($d < $min) {
                        $min = $d;
                    }
                }
                $d2[] = $min;
            }
            $sum = array_sum($d2);
            if ($sum <= 0) {
                $pick = $rng->intBetween(0, $n - 1);
                $centers[] = $points[$pick];
                continue;
            }
            $target = $rng->between(0, $sum);
            $acc = 0.0;
            $picked = null;
            foreach ($d2 as $i => $w) {
                $acc += $w;
                if ($acc >= $target) {
                    $picked = $i;
                    break;
                }
            }
            $picked = $picked ?? ($n - 1);
            $centers[] = $points[$picked];
        }

        $labels = array_fill(0, $n, 0);
        $prevInertia = PHP_FLOAT_MAX;

        for ($iter = 0; $iter < $maxIterations; $iter++) {
            foreach ($points as $i => $p) {
                $best = 0;
                $bestD = PHP_FLOAT_MAX;
                foreach ($centers as $j => $c) {
                    $d = $this->sqDist($p, $c);
                    if ($d < $bestD) {
                        $bestD = $d;
                        $best = $j;
                    }
                }
                $labels[$i] = $best;
            }

            $newCenters = array_fill(0, $k, ['lat' => 0.0, 'lng' => 0.0]);
            $counts = array_fill(0, $k, 0);
            foreach ($points as $i => $p) {
                $j = $labels[$i];
                $newCenters[$j]['lat'] += $p['lat'];
                $newCenters[$j]['lng'] += $p['lng'];
                $counts[$j]++;
            }
            $moved = false;
            for ($j = 0; $j < $k; $j++) {
                if ($counts[$j] > 0) {
                    $newCenters[$j]['lat'] /= $counts[$j];
                    $newCenters[$j]['lng'] /= $counts[$j];
                }
                if ($this->sqDist($newCenters[$j], $centers[$j]) > $tolerance * $tolerance) {
                    $moved = true;
                }
            }
            $centers = $newCenters;

            $inertia = $this->inertia($points, $centers, $labels);
            if (!$moved || abs($prevInertia - $inertia) < $tolerance) {
                break;
            }
            $prevInertia = $inertia;
        }

        return [$centers, $labels];
    }

    private function sqDist(array $a, array $b): float
    {
        $dLat = $a['lat'] - $b['lat'];
        $dLng = $a['lng'] - $b['lng'];

        return $dLat * $dLat + $dLng * $dLng;
    }

    private function inertia(array $points, array $centers, array $labels): float
    {
        $total = 0.0;
        foreach ($points as $i => $p) {
            $total += $this->sqDist($p, $centers[$labels[$i]]);
        }

        return $total;
    }
}
