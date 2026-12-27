<?php

namespace App\Experimental\Contracts;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Distances\DistanceMatrix;

/**
 * Contrato del secuenciador intra-ruta (SPEC-011, T005, CA-1).
 *
 * Recibe la asignación de paquetes fija (route_id => [delivery_id]) y devuelve
 * el orden de visita por ruta. Runner y evaluador dependen de esta interfaz,
 * no de una clase concreta (SPEC-011 T006, RNF-7).
 */
interface TourSequencer
{
    /** Nombre canónico del método (p. ej. BL-S, 2-opt, Or-opt). */
    public function name(): string;

    /** Método de ordenamiento: neutral | 2-opt | or-opt. */
    public function method(): string;

    /** Parámetros por defecto (deterministas; seed explícita). */
    public function defaultParams(): array;

    /**
     * @param array<string, array<int, int>> $assignment route_id => [delivery_id]
     * @return array<string, array{route_id:string, tour:array<int,int>, distance_km:float, duration_min:?float, search?:array{termination:string, passes:int, evaluations:int}}>
     */
    public function sequence(Instance $instance, DistanceMatrix $distances, array $assignment): array;
}
