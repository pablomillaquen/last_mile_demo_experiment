<?php

namespace Tests\Feature;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Strategies\Baselines\DeterministicSeederBaseline;
use App\Experimental\Strategies\Baselines\RandomControlBaseline;
use Tests\TestCase;

class BaselineStrategiesTest extends TestCase
{
    private function makeInstance(int $seed, int $n, string $distribution): Instance
    {
        return (new InstanceGenerator(new FrozenBenchmark()))->generate($seed, $n, $distribution);
    }

    public function test_blt_is_deterministic_and_respects_capacity(): void
    {
        $instance = $this->makeInstance(101, 150, 'concentrated');
        $matrix = DistanceMatrix::geodesic($instance);
        $strategy = new DeterministicSeederBaseline();

        $a1 = $strategy->assign($instance, $matrix, $strategy->defaultParams());
        $a2 = $strategy->assign($instance, $matrix, $strategy->defaultParams());

        $this->assertSame($a1, $a2, 'BL-T debe ser determinista');

        $ids = [];
        $overCapacity = 0;
        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);
        foreach ($a1 as $route => $routeIds) {
            $ids = array_merge($ids, $routeIds);
            if (count($routeIds) > $capacity) {
                $overCapacity++;
            }
        }

        sort($ids, SORT_NUMERIC);
        $this->assertSame($instance->ids(), $ids, 'BL-T asigna todos los paquetes exactamente una vez');
        $this->assertCount(FrozenBenchmark::FLEET_SIZE, $a1, 'BL-T produce FLEET_SIZE rutas');
        $this->assertSame(0, $overCapacity, 'Ninguna ruta excede la capacidad ceil(N/4)');
    }

    public function test_blc_is_deterministic_and_respects_capacity(): void
    {
        $instance = $this->makeInstance(107, 500, 'dispersed');
        $matrix = DistanceMatrix::geodesic($instance);
        $strategy = new RandomControlBaseline();

        $a1 = $strategy->assign($instance, $matrix, $strategy->defaultParams());
        $a2 = $strategy->assign($instance, $matrix, $strategy->defaultParams());

        $this->assertSame($a1, $a2, 'BL-C debe ser determinista con la misma seed');
        $this->assertCount(FrozenBenchmark::FLEET_SIZE, $a1);

        $ids = [];
        foreach ($a1 as $routeIds) {
            $this->assertLessThanOrEqual(FrozenBenchmark::capacityFor(500), count($routeIds));
            $ids = array_merge($ids, $routeIds);
        }

        sort($ids, SORT_NUMERIC);
        $this->assertSame($instance->ids(), $ids, 'BL-C asigna todos los paquetes exactamente una vez');
    }
}
