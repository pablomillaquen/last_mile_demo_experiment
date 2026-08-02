<?php

namespace App\Experimental\Strategies\Partitioning;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * A2 — Balanced K-Means (spec.md §4): A1 + rebalanceo por capacidad tras la
 * asignación (capacidad = paquetes, ceil(N/flota)).
 *
 * Estrategia de rebalanceo determinista: mientras alguna ruta exceda la
 * capacidad, se mueve el paquete más cercano a otra ruta con menor carga
 * (reposición al centroide receptor vía geodésica).
 */
class BalancedKMeansStrategy implements AssignmentStrategy
{
    public function name(): string
    {
        return 'A2-BalancedKMeans';
    }

    public function family(): string
    {
        return 'partitioning';
    }

    public function defaultParams(): array
    {
        return config('experimental.strategies.A2-BalancedKMeans', [
            'k' => FrozenBenchmark::FLEET_SIZE,
            'init' => 'kmeans++',
            'max_iterations' => 100,
            'tolerance' => 0.001,
            'seed' => 0,
            'repetitions' => 1,
            'capacity_tolerance' => 0,
        ]);
    }

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $k = (int) ($params['k'] ?? FrozenBenchmark::FLEET_SIZE);
        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);
        $capacityTolerance = (int) ($params['capacity_tolerance'] ?? 1);

        // 1) K-Means puro (A1) con los mismos parámetros.
        $kmeans = new KMeansStrategy();
        $base = $kmeans->assign($instance, $distances, [
            'k' => $k,
            'init' => $params['init'] ?? 'kmeans++',
            'max_iterations' => $params['max_iterations'] ?? 100,
            'tolerance' => $params['tolerance'] ?? 0.001,
            'seed' => $params['seed'] ?? 0,
            'repetitions' => $params['repetitions'] ?? 1,
        ]);

        // 2) Rebalanceo por capacidad (determinista, iterativo).
        $limit = $capacity + $capacityTolerance;

        $moved = true;
        $guard = 0;
        while ($moved && $guard < $instance->nPackages) {
            $moved = false;
            $guard++;

            $over = null;
            foreach ($base as $route => $ids) {
                if (count($ids) > $limit) {
                    $over = $route;
                    break;
                }
            }
            if ($over === null) {
                break;
            }

            $ids = $base[$over];
            $routeIds = array_keys($base);
            $under = null;
            foreach ($routeIds as $route) {
                if ($route !== $over && count($base[$route]) < $capacity) {
                    $under = $route;
                    break;
                }
            }
            if ($under === null) {
                break;
            }

            // Mover el paquete de $over con menor distancia al centroide de $under.
            $underCentroid = $this->centroidOf($instance, $base[$under]);
            $candidate = null;
            $candidateId = null;
            $candidateDist = PHP_FLOAT_MAX;
            foreach ($ids as $id) {
                $d = $this->deliveryOf($instance, $id);
                $dist = DistanceMatrix::haversine(
                    $underCentroid['lat'], $underCentroid['lng'],
                    $d['lat'], $d['lng']
                );
                if ($dist < $candidateDist) {
                    $candidateDist = $dist;
                    $candidateId = $id;
                }
            }

            $base[$over] = array_values(array_filter($base[$over], fn($id) => $id !== $candidateId));
            $base[$under][] = $candidateId;
            $moved = true;
        }

        return array_filter($base, fn($route) => $route !== []);
    }

    private function centroidOf(Instance $instance, array $ids): array
    {
        $lat = 0.0;
        $lng = 0.0;
        foreach ($ids as $id) {
            $d = $this->deliveryOf($instance, $id);
            $lat += $d['lat'];
            $lng += $d['lng'];
        }
        $n = count($ids);
        if ($n === 0) {
            return ['lat' => 0.0, 'lng' => 0.0];
        }

        return ['lat' => $lat / $n, 'lng' => $lng / $n];
    }

    private function deliveryOf(Instance $instance, int $id): array
    {
        foreach ($instance->deliveries as $d) {
            if ($d['id'] === $id) {
                return $d;
            }
        }
        throw new \InvalidArgumentException("Paquete $id no existe.");
    }
}
