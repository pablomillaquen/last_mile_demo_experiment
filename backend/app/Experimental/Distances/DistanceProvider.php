<?php

namespace App\Experimental\Distances;

use App\Experimental\Benchmark\Instance;

interface DistanceProvider
{
    public function build(Instance $instance): DistanceMatrix;
}
