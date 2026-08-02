<?php

namespace App\Experimental\Distances;

use App\Experimental\Benchmark\Instance;

/**
 * Proveedor geodésico puro (haversine): modo rápido/determinista, usado como
 * fallback y para corridas de validación/calibración sin costo vial (H012).
 */
class GeodesicDistanceProvider implements DistanceProvider
{
    public function build(Instance $instance): DistanceMatrix
    {
        return DistanceMatrix::geodesic($instance);
    }
}
