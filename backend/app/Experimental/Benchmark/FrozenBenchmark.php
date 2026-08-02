<?php

namespace App\Experimental\Benchmark;

class FrozenBenchmark
{
    /**
     * Set congelado del benchmark (spec.md §4, D016, D021).
     * Las instancias de calibración quedan excluidas de la comparación (CA-11).
     *
     * Formato: seed => [n_packages, distribution]
     */
    public const COMPARISON = [
        101 => [150, 'concentrated'],
        102 => [150, 'concentrated'],
        103 => [300, 'concentrated'],
        104 => [300, 'concentrated'],
        105 => [300, 'mixed'],
        106 => [300, 'mixed'],
        107 => [500, 'dispersed'],
        108 => [500, 'dispersed'],
        109 => [500, 'very_dispersed'],
        110 => [500, 'very_dispersed'],
    ];

    public const CALIBRATION = [
        201 => [200, 'concentrated'],
        202 => [350, 'mixed'],
        203 => [500, 'dispersed'],
    ];

    /** Depósito fijo: bodega actual del seeder (SPEC-010, dominio Valparaíso). */
    public const DEPOT = ['lat' => -33.045, 'lng' => -71.620];

    /** Bounding box aproximado de Gran Valparaíso para generar coordenadas. */
    public const BBOX = [
        'lat_min' => -33.10,
        'lat_max' => -32.90,
        'lng_min' => -71.66,
        'lng_max' => -71.35,
    ];

    public const FLEET_SIZE = 4;

    public static function comparisonSeeds(): array
    {
        return array_keys(self::COMPARISON);
    }

    public static function calibrationSeeds(): array
    {
        return array_keys(self::CALIBRATION);
    }

    public static function allSeeds(): array
    {
        return array_merge(self::comparisonSeeds(), self::calibrationSeeds());
    }

    public static function capacityFor(int $nPackages): int
    {
        return (int) ceil($nPackages / self::FLEET_SIZE);
    }
}
