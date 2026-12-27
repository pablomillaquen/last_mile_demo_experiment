<?php

namespace App\Experimental\Runner;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Experimental\Distances\DistanceProvider;
use App\Experimental\Evaluator\AssignmentEvaluator;
use App\Experimental\Sequencer\SequencerRegistry;
use InvalidArgumentException;

/**
 * Ejecuta secuenciadores sobre las asignaciones B3 congeladas (SPEC-011 H2).
 * No recalcula la asignación: solo reordena (sequence) y evalúa con el mismo
 * evaluador de SPEC-010. Registra M-11 como tiempo de ejecución de sequence().
 */
class SequencingRunner
{
    public function __construct(
        private DistanceProvider $provider,
        private SequencerRegistry $registry,
    ) {}

    /**
     * @param array<int, array<string, mixed>> $rows filas congeladas por seed
     * @param array<int, string> $sequencerNames
     * @return array{results: array<string, array<int, array<string, mixed>>>, elapsed_seconds: float}
     */
    public function run(array $rows, array $sequencerNames): array
    {
        $started = microtime(true);
        $sequencers = [];

        foreach ($sequencerNames as $name) {
            if (!$this->registry->has($name)) {
                throw new InvalidArgumentException("Secuenciador desconocido: {$name}");
            }
            $metadata = $this->registry->metadata($name);
            $sequencers[$name] = [
                'metadata' => $metadata,
                'sequencer' => $this->registry->make($name),
            ];
        }

        $results = array_fill_keys($sequencerNames, []);

        foreach ($rows as $seed => $row) {
            $seed = (int) $seed;
            $nPackages = (int) $row['n_packages'];
            [, $distribution] = FrozenBenchmark::COMPARISON[$seed] ?? [$nPackages, 'mixed'];
            $instance = (new InstanceGenerator())->generate($seed, $nPackages, $distribution, false);
            $matrix = $this->provider->build($instance);
            $assignment = $row['assignment'];
            $rowSha = (string) $row['row_sha256'];

            foreach ($sequencers as $name => $entry) {
                $sequencer = $entry['sequencer'];
                $t0 = microtime(true);
                $sequenced = $sequencer->sequence($instance, $matrix, $assignment);
                $elapsed = microtime(true) - $t0;

                $evaluator = new AssignmentEvaluator($sequencer);
                $metrics = $evaluator->evaluate($instance, $matrix, $assignment, $sequenced, 'sequencer');
                $metrics['M-11'] = round($elapsed, 6);

                $search = [];
                foreach ($sequenced as $routeId => $route) {
                    if (isset($route['search']) && is_array($route['search'])) {
                        $search[(string) $routeId] = $route['search'];
                    }
                }

                $results[$name][$seed] = [
                    'sequencer' => $name,
                    'method' => $entry['metadata']['method'],
                    'params' => $entry['metadata']['params'],
                    'instance_seed' => $seed,
                    'n_packages' => $nPackages,
                    'distance_mode' => $matrix->mode,
                    'assignment_row_sha256' => $rowSha,
                    'metrics' => $metrics,
                    'search' => $search !== [] ? $search : null,
                    'tours_sha256' => $this->toursHash($sequenced),
                ];
            }
        }

        return [
            'results' => $results,
            'elapsed_seconds' => round(microtime(true) - $started, 4),
        ];
    }

    private function toursHash(array $sequenced): string
    {
        $canonical = [];
        foreach ($sequenced as $routeId => $route) {
            $canonical[(string) $routeId] = [
                'route_id' => (string) $route['route_id'],
                'tour' => $route['tour'],
                'distance_km' => $route['distance_km'],
                'duration_min' => $route['duration_min'],
            ];
        }
        ksort($canonical);

        return hash('sha256', (string) json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
