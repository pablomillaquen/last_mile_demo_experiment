<?php

namespace App\Experimental\Benchmark;

class InstanceGenerator
{
    public function generate(int $seed, int $nPackages, string $distribution, bool $isCalibration = false): Instance
    {
        $rng = new SeededRandom($seed);
        $deliveries = match ($distribution) {
            'concentrated' => $this->concentrated($rng, $nPackages),
            'mixed' => $this->mixed($rng, $nPackages),
            'dispersed' => $this->dispersed($rng, $nPackages),
            'very_dispersed' => $this->dispersed($rng, $nPackages, 1.4),
            default => throw new \InvalidArgumentException("Distribución inválida: $distribution"),
        };

        usort($deliveries, fn($a, $b) => $a['id'] <=> $b['id']);

        return new Instance(
            seed: $seed,
            nPackages: $nPackages,
            distribution: $distribution,
            isCalibration: $isCalibration,
            deliveries: $deliveries,
            depot: FrozenBenchmark::DEPOT,
        );
    }

    private function concentrated(SeededRandom $rng, int $n): array
    {
        $bbox = FrozenBenchmark::BBOX;
        $centers = $rng->intBetween(1, 2);
        $points = [];

        for ($c = 0; $c < $centers; $c++) {
            $clat = $rng->between($bbox['lat_min'], $bbox['lat_max']);
            $clng = $rng->between($bbox['lng_min'], $bbox['lng_max']);
            $radius = $rng->between(0.005, 0.015);

            $perCluster = (int) ceil($n / $centers);
            for ($i = 0; $i < $perCluster && count($points) < $n; $i++) {
                $points[] = $this->near($rng, $clat, $clng, $radius);
            }
        }

        return $this->finalize($points, $rng, $n);
    }

    private function mixed(SeededRandom $rng, int $n): array
    {
        $bbox = FrozenBenchmark::BBOX;
        $points = [];

        $clusters = $rng->intBetween(1, 2);
        $clusterTotal = (int) floor($n * 0.6);
        $assigned = 0;

        for ($c = 0; $c < $clusters && $assigned < $clusterTotal; $c++) {
            $clat = $rng->between($bbox['lat_min'], $bbox['lat_max']);
            $clng = $rng->between($bbox['lng_min'], $bbox['lng_max']);
            $radius = $rng->between(0.005, 0.02);

            $perCluster = (int) ceil($clusterTotal / $clusters);
            for ($i = 0; $i < $perCluster && $assigned < $clusterTotal; $i++) {
                $points[] = $this->near($rng, $clat, $clng, $radius);
                $assigned++;
            }
        }

        while (count($points) < $n) {
            $points[] = $this->dispersedPoint($rng);
        }

        return $this->finalize($points, $rng, $n);
    }

    private function dispersed(SeededRandom $rng, int $n, float $stretch = 1.0): array
    {
        $points = [];
        for ($i = 0; $i < $n; $i++) {
            $points[] = $this->dispersedPoint($rng, $stretch);
        }

        return $this->finalize($points, $rng, $n);
    }

    private function dispersedPoint(SeededRandom $rng, float $stretch = 1.0): array
    {
        $bbox = FrozenBenchmark::BBOX;
        $lat = $rng->between($bbox['lat_min'], $bbox['lat_max']);
        $lng = $rng->between($bbox['lng_min'], $bbox['lng_max']);

        // En very_dispersed, re-centrar el bounding box en Valparaíso ampliando
        // la extensión (clamp al bbox real para no salir del dominio).
        if ($stretch > 1.0) {
            $centerLat = ($bbox['lat_min'] + $bbox['lat_max']) / 2;
            $centerLng = ($bbox['lng_min'] + $bbox['lng_max']) / 2;
            $lat = $centerLat + ($lat - $centerLat) * $stretch;
            $lng = $centerLng + ($lng - $centerLng) * $stretch;
            $lat = max($bbox['lat_min'], min($bbox['lat_max'], $lat));
            $lng = max($bbox['lng_min'], min($bbox['lng_max'], $lng));
        }

        return ['lat' => round($lat, 6), 'lng' => round($lng, 6)];
    }

    private function near(SeededRandom $rng, float $lat, float $lng, float $radius): array
    {
        $dlat = $rng->between(-$radius, $radius);
        $dlng = $rng->between(-$radius, $radius);

        return ['lat' => round($lat + $dlat, 6), 'lng' => round($lng + $dlng, 6)];
    }

    private function finalize(array $points, SeededRandom $rng, int $n): array
    {
        // Asignar ids deterministas 1..N (shuffle fijo derivado del PRNG).
        $ids = range(1, $n);
        for ($i = count($ids) - 1; $i > 0; $i--) {
            $j = $rng->intBetween(0, $i);
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }

        return array_map(fn($p, $i) => [
            'id' => $ids[$i],
            'lat' => $p['lat'],
            'lng' => $p['lng'],
        ], array_slice($points, 0, $n), array_keys(array_slice($points, 0, $n)));
    }
}
