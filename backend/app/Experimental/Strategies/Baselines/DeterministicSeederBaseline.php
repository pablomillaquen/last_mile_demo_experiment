<?php

namespace App\Experimental\Strategies\Baselines;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * BL-T (técnico, D020): asignación determinista por zonas fijas, equivalente
 * a la asignación manual que reproduce RouteMeasurementDemoSeeder (centroides
 * fijos de Concón / Viña Centro / Valparaíso / Quilpué-Villa Alemana).
 *
 * Es 100% determinista (no usa distancias ni parámetros) y produce exactamente
 * FLEET_SIZE rutas comparables con el resto de las estrategias.
 */
class DeterministicSeederBaseline implements AssignmentStrategy
{
    public function name(): string
    {
        return 'BL-T';
    }

    public function family(): string
    {
        return 'baseline';
    }

    public function defaultParams(): array
    {
        return [];
    }

    /** Centroides fijos de las zonas del seeder (Gran Valparaíso). */
    private const ZONES = [
        'Z1-Concon'       => ['lat' => -32.929, 'lng' => -71.522],
        'Z2-VinaCentro'   => ['lat' => -33.025, 'lng' => -71.548],
        'Z3-Valparaiso'   => ['lat' => -33.044, 'lng' => -71.627],
        'Z4-Quilpue'      => ['lat' => -33.050, 'lng' => -71.440],
    ];

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $routes = [];
        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);

        // Vecino más cercano por centroide de zona (geodésico, determinista).
        $zoneOf = [];
        foreach ($instance->deliveries as $d) {
            $bestZone = null;
            $bestDist = PHP_FLOAT_MAX;
            foreach (self::ZONES as $zone => $z) {
                $dist = DistanceMatrix::haversine($z['lat'], $z['lng'], $d['lat'], $d['lng']);
                if ($dist < $bestDist) {
                    $bestDist = $dist;
                    $bestZone = $zone;
                }
            }
            $zoneOf[$d['id']] = $bestZone;
            $routes[$bestZone][] = $d['id'];
        }

        // El seeder produce rutas balanceadas: sobre-desborde se reparte en
        // round-robin a la ruta con menor carga para respetar la capacidad.
        $result = [];
        $loads = [];
        foreach (array_keys(self::ZONES) as $zone) {
            $result[$zone] = [];
            $loads[$zone] = 0;
        }

        $sortedIds = array_keys($zoneOf);
        sort($sortedIds, SORT_NUMERIC);
        foreach ($sortedIds as $id) {
            $zone = $zoneOf[$id];
            if ($loads[$zone] < $capacity) {
                $result[$zone][] = $id;
                $loads[$zone]++;
                continue;
            }
            $minZone = array_search(min($loads), $loads, true);
            $result[$minZone][] = $id;
            $loads[$minZone]++;
        }

        return array_filter($result, fn($route) => $route !== []);
    }
}
