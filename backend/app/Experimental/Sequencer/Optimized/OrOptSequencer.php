<?php

namespace App\Experimental\Sequencer\Optimized;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\TourSequencer;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Sequencer\NeutralTourSequencer;
use App\Experimental\Sequencer\TourCost;

/**
 * Or-opt intra-ruta (SPEC-011, T008).
 *
 * Parte del tour del secuenciador neutro BL-S y reubica segmentos contiguos
 * de longitud 1..3 (sin invertir su orden interno) en otra posición de la
 * misma ruta cuando la distancia disminuye estrictamente. Aceptar solo mejoras
 * estrictas garantiza que M-9 nunca empeore frente a BL-S (T012). Sin
 * aleatoriedad: orden de búsqueda fijo (seed explícita por contrato, D002).
 * Iteraciones acotadas.
 */
class OrOptSequencer implements TourSequencer
{
    private const EPSILON = 1e-9;

    private array $params;

    public function __construct(array $params = [])
    {
        $this->params = array_merge($this->defaultParams(), $params);
    }

    public function name(): string
    {
        return 'Or-opt';
    }

    public function method(): string
    {
        return 'or-opt';
    }

    public function defaultParams(): array
    {
        return [
            'seed' => 0,
            'segment_lengths' => [1, 2, 3],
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
        $m = count($tour) - 2;
        if ($m <= 1) {
            return [
                'tour' => $tour,
                'search' => ['termination' => 'converged', 'passes' => 0, 'evaluations' => 0],
            ];
        }

        $lengths = array_values(array_unique(array_map('intval', (array) $this->params['segment_lengths'])));
        sort($lengths);
        $maxPasses = max(1, (int) $this->params['max_passes']);
        $maxEvaluations = max(1, (int) $this->params['max_evaluations']);
        $evaluations = 0;
        $passes = 0;
        $termination = 'converged';

        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $passes++;
            $improved = false;

            foreach ($lengths as $length) {
                if ($length < 1 || $length > $m) {
                    continue;
                }

                for ($i = 1; $i + $length - 1 <= $m; $i++) {
                    $prev = $tour[$i - 1];
                    $first = $tour[$i];
                    $last = $tour[$i + $length - 1];
                    $next = $tour[$i + $length];

                    $removal = $distances->distanceKm($prev, $next)
                        - $distances->distanceKm($prev, $first)
                        - $distances->distanceKm($last, $next);

                    $remaining = array_merge(
                        array_slice($tour, 0, $i),
                        array_slice($tour, $i + $length)
                    );
                    $remainingCount = count($remaining);

                    for ($p = 1; $p < $remainingCount; $p++) {
                        if ($evaluations >= $maxEvaluations) {
                            $termination = 'max_evaluations';
                            break 3;
                        }
                        $evaluations++;

                        $a = $remaining[$p - 1];
                        $b = $remaining[$p];
                        $insertion = $distances->distanceKm($a, $first)
                            + $distances->distanceKm($last, $b)
                            - $distances->distanceKm($a, $b);

                        if ($removal + $insertion < -self::EPSILON) {
                            $segment = array_slice($tour, $i, $length);
                            array_splice($remaining, $p, 0, $segment);
                            $tour = $remaining;
                            $improved = true;
                            break 3;
                        }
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
}
