<?php

namespace App\Experimental\Strategies\Baselines;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\SeededRandom;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;

/**
 * BL-C (control, D020): asignación aleatoria con seed determinista, equivalente
 * al RandomAssignmentSeeder (SPEC-002). Baraja los paquetes y los reparte en
 * FLEET_SIZE rutas de capacidad ceil(N/4).
 */
class RandomControlBaseline implements AssignmentStrategy
{
    public function name(): string
    {
        return 'BL-C';
    }

    public function family(): string
    {
        return 'baseline';
    }

    public function defaultParams(): array
    {
        return ['seed' => 0];
    }

    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array
    {
        $ids = $instance->ids();
        $rng = new SeededRandom((int) ($params['seed'] ?? 0) + $instance->seed);
        $this->shuffle($rng, $ids);

        $capacity = FrozenBenchmark::capacityFor($instance->nPackages);
        $result = [];
        foreach ($ids as $k => $id) {
            $route = (string) ($k % FrozenBenchmark::FLEET_SIZE);
            $result['R' . $route][] = $id;
        }

        return $result;
    }

    private function shuffle(SeededRandom $rng, array &$items): void
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $rng->intBetween(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
    }
}
