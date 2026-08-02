<?php

namespace App\Experimental\Benchmark;

class Instance
{
    /**
     * @param int                $seed
     * @param int                $nPackages
     * @param string             $distribution concentrated | mixed | dispersed | very_dispersed
     * @param bool               $isCalibration
     * @param array<int, array{id:int, lat:float, lng:float}> $deliveries
     * @param array{lat:float, lng:float} $depot
     */
    public function __construct(
        public readonly int $seed,
        public readonly int $nPackages,
        public readonly string $distribution,
        public readonly bool $isCalibration,
        public readonly array $deliveries,
        public readonly array $depot,
        public readonly string $domain = 'valparaiso',
    ) {}

    public function ids(): array
    {
        return array_map(fn($d) => $d['id'], $this->deliveries);
    }
}
