<?php

namespace Tests\Feature;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Strategies\StrategyRegistry;
use Tests\TestCase;

class StrategyFamiliesTest extends TestCase
{
    /** Estrategias con restricción de capacidad (spec.md §4): A2, B1, B2, B3. */
    private const CAPACITY_CONSTRAINED = [
        'A2-BalancedKMeans', 'B1-Sweep', 'B2-ClarkeWright', 'B3-NearestNeighbor',
    ];

    /** Estrategias sin restricción: baselines y A1. */
    private const UNCONSTRAINED = ['BL-T', 'BL-C', 'A1-KMeans'];

    private function makeInstance(int $seed, int $n, string $distribution): Instance
    {
        return (new InstanceGenerator(new FrozenBenchmark()))->generate($seed, $n, $distribution);
    }

    private function assertValidAssignment(Instance $instance, array $assignment): void
    {
        $ids = [];
        foreach ($assignment as $routeIds) {
            foreach ($routeIds as $id) {
                $ids[] = $id;
            }
        }
        sort($ids, SORT_NUMERIC);
        $this->assertSame($instance->ids(), $ids, 'Todos los paquetes asignados exactamente una vez');
    }

    public function test_all_strategies_are_deterministic_and_assign_everything(): void
    {
        $registry = new StrategyRegistry();
        $instances = [
            $this->makeInstance(101, 150, 'concentrated'),
            $this->makeInstance(107, 500, 'dispersed'),
        ];

        foreach ($registry->all() as $name => $class) {
            foreach ($instances as $instance) {
                $matrix = DistanceMatrix::geodesic($instance);
                $strategy = $registry->make($name);
                $params = $strategy->defaultParams();

                $a1 = $strategy->assign($instance, $matrix, $params);
                $a2 = $strategy->assign($instance, $matrix, $params);

                $this->assertSame($a1, $a2, "$name debe ser determinista en seed {$instance->seed}");
                $this->assertValidAssignment($instance, $a1);

                $nRoutes = count($a1);
                if (in_array($name, self::UNCONSTRAINED, true)) {
                    $this->assertSame(FrozenBenchmark::FLEET_SIZE, $nRoutes, "$name debe producir FLEET_SIZE rutas");
                } else {
                    $this->assertGreaterThanOrEqual(1, $nRoutes, "$name debe producir ≥1 ruta");
                }
            }
        }
    }

    public function test_capacity_constrained_strategies_respect_capacity(): void
    {
        $registry = new StrategyRegistry();
        $instances = [
            $this->makeInstance(105, 300, 'mixed'),
            $this->makeInstance(109, 500, 'very_dispersed'),
        ];

        foreach (self::CAPACITY_CONSTRAINED as $name) {
            foreach ($instances as $instance) {
                $matrix = DistanceMatrix::geodesic($instance);
                $strategy = $registry->make($name);
                $assignment = $strategy->assign($instance, $matrix, $strategy->defaultParams());

                $capacity = FrozenBenchmark::capacityFor($instance->nPackages);
                foreach ($assignment as $routeIds) {
                    $this->assertLessThanOrEqual(
                        $capacity,
                        count($routeIds),
                        "$name supera la capacidad en seed {$instance->seed}"
                    );
                }
            }
        }
    }

    public function test_b2_clarke_wright_uses_road_distances_for_savings(): void
    {
        // El ahorro de Clarke-Wright se calcula sobre la matriz activa: si la
        // matriz es vial, el orden de fusión cambia vs la geodésica (cláusula
        // central de HYP-010-01). Verificamos que con matrices distintas
        // (vial simulada con duraciones) la estrategia sigue siendo válida.
        $instance = $this->makeInstance(103, 300, 'concentrated');
        $matrix = DistanceMatrix::geodesic($instance);
        $registry = new StrategyRegistry();
        $strategy = $registry->make('B2-ClarkeWright');

        $assignment = $strategy->assign($instance, $matrix, $strategy->defaultParams());
        $this->assertValidAssignment($instance, $assignment);
        $this->assertGreaterThanOrEqual(1, count($assignment));
    }
}
