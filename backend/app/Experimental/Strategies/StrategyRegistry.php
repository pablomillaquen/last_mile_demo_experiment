<?php

namespace App\Experimental\Strategies;

use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Strategies\Baselines\DeterministicSeederBaseline;
use App\Experimental\Strategies\Baselines\RandomControlBaseline;
use App\Experimental\Strategies\Partitioning\BalancedKMeansStrategy;
use App\Experimental\Strategies\Partitioning\KMeansStrategy;
use App\Experimental\Strategies\RouteBuilding\ClarkeWrightStrategy;
use App\Experimental\Strategies\RouteBuilding\NearestNeighborStrategy;
use App\Experimental\Strategies\RouteBuilding\SweepStrategy;

/**
 * Registro de estrategias (RF-2): fuente única de verdad para la corrida
 * completa. Agregar una estrategia aquí la hace elegible sin tocar runner
 * ni evaluador (CA-1).
 */
class StrategyRegistry
{
    /** @var array<string, class-string<AssignmentStrategy>> */
    private const STRATEGIES = [
        'BL-T' => DeterministicSeederBaseline::class,
        'BL-C' => RandomControlBaseline::class,
        'A1-KMeans' => KMeansStrategy::class,
        'A2-BalancedKMeans' => BalancedKMeansStrategy::class,
        'B1-Sweep' => SweepStrategy::class,
        'B2-ClarkeWright' => ClarkeWrightStrategy::class,
        'B3-NearestNeighbor' => NearestNeighborStrategy::class,
    ];

    /** @return array<string, class-string<AssignmentStrategy>> */
    public function all(): array
    {
        return self::STRATEGIES;
    }

    public function has(string $name): bool
    {
        return isset(self::STRATEGIES[$name]);
    }

    public function make(string $name): AssignmentStrategy
    {
        if (!$this->has($name)) {
            throw new \InvalidArgumentException("Estrategia desconocida: $name");
        }

        return new (self::STRATEGIES[$name])();
    }
}
