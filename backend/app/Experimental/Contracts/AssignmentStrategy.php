<?php

namespace App\Experimental\Contracts;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Distances\DistanceMatrix;

interface AssignmentStrategy
{
    public function name(): string;

    /** partitioning | route_building | baseline */
    public function family(): string;

    /** Parámetros por defecto (calibración común, spec.md §Calibración). */
    public function defaultParams(): array;

    /**
     * @return array<string, array<int, int>>  route_id => [delivery_id, ...]
     */
    public function assign(Instance $instance, DistanceMatrix $distances, array $params): array;
}
