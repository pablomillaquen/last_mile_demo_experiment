<?php

namespace Tests\Feature;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Experimental\Contracts\TourSequencer;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Evaluator\AssignmentEvaluator;
use App\Experimental\Runner\AssignmentRunner;
use App\Experimental\Sequencer\NeutralTourSequencer;
use App\Experimental\Sequencer\Optimized\OrOptSequencer;
use App\Experimental\Sequencer\Optimized\TwoOptSequencer;
use App\Experimental\Sequencer\SequencerRegistry;
use App\Experimental\Sequencer\TourCost;
use Tests\TestCase;

/**
 * SPEC-011 H1 — verificación del contrato de secuenciador (T005–T012).
 * La entrada es el artefacto congelado de T004 (asignaciones B3), no se
 * recalcula ninguna asignación.
 */
class TourSequencerTest extends TestCase
{
    public function test_registry_exposes_bl_s_2opt_oropt_and_default_sequencer_is_bl_s(): void
    {
        $this->assertSame('BL-S', config('experimental.sequencer'));

        $registry = app(SequencerRegistry::class);
        $all = $registry->all();
        $this->assertSame(['BL-S', '2-opt', 'Or-opt'], array_keys($all));

        foreach ($all as $name => $meta) {
            $this->assertSame($name, $meta['name']);
            $this->assertSame('deterministic', $meta['determinism']);
            $this->assertArrayHasKey('method', $meta);
            $this->assertArrayHasKey('params', $meta);
        }

        $this->assertSame('neutral', $all['BL-S']['method']);
        $this->assertSame('2-opt', $all['2-opt']['method']);
        $this->assertSame('or-opt', $all['Or-opt']['method']);
        $this->assertSame(0, $all['2-opt']['params']['seed']);
        $this->assertSame([1, 2, 3], $all['Or-opt']['params']['segment_lengths']);

        $this->assertInstanceOf(NeutralTourSequencer::class, $registry->make('BL-S'));
        $this->assertInstanceOf(TwoOptSequencer::class, $registry->make('2-opt'));
        $this->assertInstanceOf(OrOptSequencer::class, $registry->make('Or-opt'));

        $active = app(TourSequencer::class);
        $this->assertInstanceOf(NeutralTourSequencer::class, $active);
        $this->assertSame('BL-S', $active->name());

        // Runner/evaluador dependen de la interfaz, no de la clase concreta (T006, CA-1).
        $this->assertSame(TourSequencer::class, $this->constructorParamType(AssignmentRunner::class));
        $this->assertSame(TourSequencer::class, $this->constructorParamType(AssignmentEvaluator::class));
    }

    public function test_sequencers_are_deterministic_and_preserve_frozen_b3_assignment(): void
    {
        $rows = $this->frozenRows();
        $this->assertCount(10, $rows);
        $this->assertArrayHasKey(101, $rows);

        $row = $rows[101];
        $instance = $this->instanceForSeed(101);
        $matrix = DistanceMatrix::geodesic($instance);
        $assignment = $row['assignment'];
        $registry = app(SequencerRegistry::class);

        foreach (['BL-S', '2-opt', 'Or-opt'] as $name) {
            $sequencer = $registry->make($name);
            $first = $sequencer->sequence($instance, $matrix, $assignment);
            $second = $sequencer->sequence($instance, $matrix, $assignment);

            $this->assertSame($first, $second, "{$name}: dos ejecuciones deben ser idénticas (CA-4)");
            $this->assertSame(array_map('strval', array_keys($assignment)), array_keys($first));

            foreach ($assignment as $routeId => $deliveryIds) {
                $sequenced = $first[(string) $routeId];
                $tour = $sequenced['tour'];

                $this->assertSame($matrix->depotIndex(), $tour[0], "{$name}: el tour inicia en el depósito");
                $this->assertSame($matrix->depotIndex(), $tour[count($tour) - 1], "{$name}: el tour termina en el depósito");
                $this->assertCount(count($deliveryIds) + 2, $tour);

                $visited = array_map(fn ($index) => $matrix->idAt($index), array_slice($tour, 1, -1));
                $expected = $deliveryIds;
                sort($visited);
                sort($expected);
                $this->assertSame($expected, $visited, "{$name}: la asignación de paquetes no debe cambiar");

                [$distance] = TourCost::of($matrix, $tour);
                $this->assertEqualsWithDelta($distance, $sequenced['distance_km'], 1e-9);
            }
        }
    }

    public function test_2opt_and_oropt_do_not_worsen_m9_against_bl_s_on_frozen_assignments(): void
    {
        $rows = $this->frozenRows();
        $registry = app(SequencerRegistry::class);
        $neutral = $registry->make('BL-S');
        $evaluator = new AssignmentEvaluator($neutral);
        $optimized = [
            '2-opt' => $registry->make('2-opt'),
            'Or-opt' => $registry->make('Or-opt'),
        ];

        foreach ($rows as $seed => $row) {
            $instance = $this->instanceForSeed((int) $seed);
            $matrix = DistanceMatrix::geodesic($instance);
            $assignment = $row['assignment'];

            $baseline = $neutral->sequence($instance, $matrix, $assignment);
            $baselineMetrics = $evaluator->evaluate($instance, $matrix, $assignment, $baseline, 'route_building');

            foreach ($optimized as $name => $sequencer) {
                $sequenced = $sequencer->sequence($instance, $matrix, $assignment);
                $metrics = $evaluator->evaluate($instance, $matrix, $assignment, $sequenced, 'route_building');

                $this->assertLessThanOrEqual(
                    $baselineMetrics['M-9'],
                    $metrics['M-9'],
                    "{$name} empeoró M-9 en seed {$seed}: {$metrics['M-9']} > {$baselineMetrics['M-9']}"
                );
                $this->assertSame(
                    array_map('strval', array_keys($assignment)),
                    array_map('strval', array_keys($sequenced))
                );
            }
        }
    }

    public function test_search_diagnostics_are_exposed_for_optimized_sequencers(): void
    {
        $rows = $this->frozenRows();
        $row = $rows[101];
        $instance = $this->instanceForSeed(101);
        $matrix = DistanceMatrix::geodesic($instance);
        $assignment = $row['assignment'];
        $registry = app(SequencerRegistry::class);
        $allowed = ['converged', 'max_passes', 'max_evaluations'];

        foreach (['2-opt', 'Or-opt'] as $name) {
            $result = $registry->make($name)->sequence($instance, $matrix, $assignment);
            $maxPasses = (int) config("experimental.sequencers.{$name}.params.max_passes");

            foreach ($result as $routeId => $route) {
                $this->assertArrayHasKey('search', $route, "{$name}: ruta {$routeId} debe exponer diagnóstico");
                $search = $route['search'];
                $this->assertContains($search['termination'], $allowed);
                $this->assertIsInt($search['passes']);
                $this->assertIsInt($search['evaluations']);
                $this->assertGreaterThanOrEqual(0, $search['passes']);
                $this->assertGreaterThanOrEqual(0, $search['evaluations']);
                $this->assertLessThanOrEqual($maxPasses, $search['passes']);
            }
        }

        // Presupuesto mínimo: la terminación debe reflejar max_evaluations.
        foreach (['2-opt' => TwoOptSequencer::class, 'Or-opt' => OrOptSequencer::class] as $name => $class) {
            $result = (new $class(['max_evaluations' => 1]))->sequence($instance, $matrix, $assignment);
            $searches = array_column($result, 'search');
            $this->assertContains('max_evaluations', array_column($searches, 'termination'), "{$name} debe reportar max_evaluations");
            foreach ($searches as $search) {
                $this->assertLessThanOrEqual(1, $search['evaluations']);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function frozenRows(): array
    {
        $path = base_path('artifacts/assignments/b3_nearest_neighbor_vial.json');
        $this->assertFileExists($path, 'Artefacto congelado de T004 ausente');

        $payload = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($payload);

        $rows = [];
        foreach ($payload['rows'] as $row) {
            $rows[(int) $row['instance_seed']] = $row;
        }
        ksort($rows);

        return $rows;
    }

    private function instanceForSeed(int $seed): Instance
    {
        [$nPackages, $distribution] = FrozenBenchmark::COMPARISON[$seed];

        return (new InstanceGenerator())->generate($seed, $nPackages, $distribution, false);
    }

    private function constructorParamType(string $class): ?string
    {
        foreach ((new \ReflectionClass($class))->getConstructor()->getParameters() as $param) {
            if ($param->getName() === 'sequencer') {
                return $param->getType()?->getName();
            }
        }

        return null;
    }
}
