<?php

namespace App\Experimental\Sequencer\Optimized;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\TourSequencer;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Sequencer\NeutralTourSequencer;
use App\Experimental\Sequencer\TourCost;

/**
 * 2-opt local intra-ruta (SPEC-011, T007).
 *
 * Parte del tour del secuenciador neutro BL-S y aplica intercambios 2-opt
 * (reversión de segmento) que disminuyan estrictamente la distancia del tour.
 * Aceptar solo mejoras estrictas garantiza que M-9 nunca empeore frente a BL-S
 * (T012). Sin aleatoriedad: orden de búsqueda fijo y tie-break determinista
 * (seed explícita por contrato, D002). Iteraciones acotadas.
 */
class TwoOptSequencer implements TourSequencer
{
    private const EPSILON = 1e-9;

    private array $params;

    public function __construct(array $params = [])
    {
        $this->params = array_merge($this->defaultParams(), $params);
    }

    public function name(): string
    {
        return '2-opt';
    }

    public function method(): string
    {
        return '2-opt';
    }

    public function defaultParams(): array
    {
        return [
            'seed' => 0,
            'max_passes' => 25,
            'max_evaluations' => 250000,
        ];
    }

    /**
     * @param array<string, array<int, int>> $assignment route_id => [delivery_id]
     * @return array<string, array{route_id:string, tour:array<int,int>, distance_km:float, duration_min:?float, search:array{termination:string, passes:int, evaluations:int}}>
     */
    public function sequence(Instance $instance, DistanceMatrix $distances, array $assignment): array
    {
        $baseline = (new NeutralTourSequencer())->sequence($instance, $distances, $assignment);
        $result = [];

        foreach ($baseline as $routeId => $route) {
            $optimized = $this->optimizeRoute($route['tour'], $distances);
            $tour = $optimized['tour'];
            [$distance, $duration] = TourCost::of($distances, $tour);
            $result[(string) $routeId] = [
                'route_id' => (string) $routeId,
                'tour' => $tour,
                'distance_km' => $distance,
                'duration_min' => $duration,
                'search' => $optimized['search'],
            ];
        }

        return $result;
    }

    /**
     * @param array<int, int> $tour índices [depot, d1, ..., dn, depot]
     * @return array{tour: array<int, int>, search: array{termination: string, passes: int, evaluations: int}}
     */
    private function optimizeRoute(array $tour, DistanceMatrix $distances): array
    {
        $tour = array_values($tour);
        $m = count($tour) - 2; // entregas entre depósito inicial y final
        if ($m <= 2) {
            return [
                'tour' => $tour,
                'search' => ['termination' => 'converged', 'passes' => 0, 'evaluations' => 0],
            ];
        }

        $maxPasses = max(1, (int) $this->params['max_passes']);
        $maxEvaluations = max(1, (int) $this->params['max_evaluations']);
        $evaluations = 0;
        $passes = 0;
        $termination = 'converged';
        $prefix = $this->reversalPrefix($tour, $distances);

        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $passes++;
            $improved = false;

            for ($i = 1; $i <= $m - 1; $i++) {
                for ($j = $i + 1; $j <= $m; $j++) {
                    if ($evaluations >= $maxEvaluations) {
                        $termination = 'max_evaluations';
                        break 2;
                    }
                    $evaluations++;

                    if ($this->delta($tour, $distances, $prefix, $i, $j) < -self::EPSILON) {
                        $segment = array_slice($tour, $i, $j - $i + 1);
                        array_splice($tour, $i, $j - $i + 1, array_reverse($segment));
                        $prefix = $this->reversalPrefix($tour, $distances);
                        $improved = true;
                    }
                }
            }

            if ($termination === 'max_evaluations') {
                break;
            }
            if (!$improved) {
                $termination = 'converged';
                break;
            }
            if ($pass === $maxPasses - 1) {
                $termination = 'max_passes';
            }
        }

        return [
            'tour' => $tour,
            'search' => [
                'termination' => $termination,
                'passes' => $passes,
                'evaluations' => $evaluations,
            ],
        ];
    }

    /**
     * Prefijo de deltas internos por reversión para matrices possibly-asimétricas:
     * pref[k] = suma_{e=0..k-1} (d(t[e+1], t[e]) - d(t[e], t[e+1])).
     *
     * @param array<int, int> $tour
     * @return array<int, float>
     */
    private function reversalPrefix(array $tour, DistanceMatrix $distances): array
    {
        $n = count($tour);
        $prefix = [0.0];

        for ($k = 0; $k < $n - 1; $k++) {
            $forward = $distances->distanceKm($tour[$k], $tour[$k + 1]);
            $backward = $distances->distanceKm($tour[$k + 1], $tour[$k]);
            $prefix[$k + 1] = $prefix[$k] + ($backward - $forward);
        }

        return $prefix;
    }

    /**
     * Delta exacto de costo al invertir el segmento t[i..j] (dirigido).
     *
     * @param array<int, int> $tour
     * @param array<int, float> $prefix
     */
    private function delta(array $tour, DistanceMatrix $distances, array $prefix, int $i, int $j): float
    {
        $before = $distances->distanceKm($tour[$i - 1], $tour[$i])
            + $distances->distanceKm($tour[$j], $tour[$j + 1]);
        $after = $distances->distanceKm($tour[$i - 1], $tour[$j])
            + $distances->distanceKm($tour[$i], $tour[$j + 1]);

        return $after - $before + ($prefix[$j] - $prefix[$i]);
    }
}
