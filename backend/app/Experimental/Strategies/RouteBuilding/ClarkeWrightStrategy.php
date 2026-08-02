<?php

namespace App\Experimental\Strategies\RouteBuilding;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * B2 — Clarke-Wright / Savings (spec.md §4): construcción **paralela** con
 * ahorros sobre distancias **viales** (matriz activa); fusiona rutas solo si
 * no excede la capacidad (ceil(N/flota)).
 *
 * Es la única estrategia que usa la red vial DURANTE la construcción
 * (cláusula central de HYP-010-01). Savings: s(i,j) = d(0,i) + d(0,j) - d(i,j).
 */
class ClarkeWrightStrategy implements AssignmentStrategy
{
    public function name(): string
    {
        return 'B2-ClarkeWright';
    }

    public function family(): string
    {
        return 'route_building';
    }

    public function defaultParams(): array
    {
        return config('experimental.strategies.B2-ClarkeWright', [
            'variant' => 'parallel',
            'merge_criterion' => 'max_savings',
        ]);
    }

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);
        $ids = $instance->ids();

        // Rutas individuales [depot, id] -> guardamos como lista de ids.
        $routes = [];
        $routeOfId = [];
        foreach ($ids as $id) {
            $routes[$id] = [$id];
            $routeOfId[$id] = $id;
        }

        // Lista de pares (i,j) con su saving vial, ordenada descendente.
        $savings = [];
        for ($a = 0; $a < count($ids); $a++) {
            for ($b = $a + 1; $b < count($ids); $b++) {
                $i = $ids[$a];
                $j = $ids[$b];
                $idxI = $distances->pointIndexOf($i);
                $idxJ = $distances->pointIndexOf($j);
                $d0 = $distances->depotIndex();
                $saving = $distances->distanceKm($d0, $idxI)
                    + $distances->distanceKm($d0, $idxJ)
                    - $distances->distanceKm($idxI, $idxJ);
                $savings[] = [
                    'i' => $i,
                    'j' => $j,
                    'saving' => $saving,
                    'tie' => $a * 100000 + $b, // determinista ante empates
                ];
            }
        }

        usort($savings, function ($x, $y) {
            if ($y['saving'] !== $x['saving']) {
                return $y['saving'] <=> $x['saving'];
            }

            return $x['tie'] <=> $y['tie'];
        });

        foreach ($savings as $s) {
            $ri = $routeOfId[$s['i']] ?? null;
            $rj = $routeOfId[$s['j']] ?? null;
            if ($ri === null || $rj === null || $ri === $rj) {
                continue;
            }

            $routeI = $routes[$ri];
            $routeJ = $routes[$rj];
            if (count($routeI) + count($routeJ) > $capacity) {
                continue;
            }

            $merged = $this->mergeRoutes($distances, $routeI, $routeJ, $s['i'], $s['j']);
            $newKey = min($ri, $rj);
            unset($routes[$ri], $routes[$rj]);
            $routes[$newKey] = $merged;
            foreach ($merged as $id) {
                $routeOfId[$id] = $newKey;
            }
        }

        $flattened = [];
        foreach ($routes as $key => $routeIds) {
            $flattened['CW' . $key] = $routeIds;
        }

        return $flattened;
    }

    /**
     * Fusiona dos rutas preservando el ahorro: conecta el extremo de A más
     * cercano a un extremo de B de modo que depot-A*-B*-depot quede coherente.
     *
     * @param array<int,int> $routeI ids de ruta A
     * @param array<int,int> $routeJ ids de ruta B
     * @return array<int,int>
     */
    private function mergeRoutes(DistanceMatrix $distances, array $routeI, array $routeJ, int $i, int $j): array
    {
        // La fusión estándar paralela conecta el fin de A con el inicio de B,
        // eligiendo orientación que minimice la distancia de conexión (i,j).
        $revI = array_reverse($routeI);
        $revJ = array_reverse($routeJ);

        $options = [
            array_merge($routeI, $routeJ),
            array_merge($routeJ, $routeI),
            array_merge($routeI, $revJ),
            array_merge($revI, $routeJ),
        ];

        $best = $options[0];
        $bestCost = $this->routeCost($distances, $best);
        foreach (array_slice($options, 1) as $opt) {
            $cost = $this->routeCost($distances, $opt);
            if ($cost < $bestCost) {
                $bestCost = $cost;
                $best = $opt;
            }
        }

        return $best;
    }

    private function routeCost(DistanceMatrix $distances, array $routeIds): float
    {
        $total = 0.0;
        $depot = $distances->depotIndex();
        $prev = $depot;
        foreach ($routeIds as $id) {
            $idx = $distances->pointIndexOf($id);
            $total += $distances->distanceKm($prev, $idx);
            $prev = $idx;
        }
        $total += $distances->distanceKm($prev, $depot);

        return $total;
    }
}
