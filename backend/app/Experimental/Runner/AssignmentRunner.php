<?php

namespace App\Experimental\Runner;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Contracts\AssignmentStrategy;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Distances\DistanceProvider;
use App\Experimental\Distances\GeodesicDistanceProvider;
use App\Experimental\Evaluator\AssignmentEvaluator;
use App\Experimental\Sequencer\NeutralTourSequencer;
use App\Models\AssignmentRun;
use Illuminate\Support\Facades\App;

class AssignmentRunner
{
    private string $mode = 'geodesic';

    public function __construct(
        private DistanceProvider $roadProvider,
        private NeutralTourSequencer $sequencer,
        private AssignmentEvaluator $evaluator,
    ) {}

    public function setMode(string $mode): void
    {
        if (!in_array($mode, ['geodesic', 'vial'], true)) {
            throw new \InvalidArgumentException("Modo inválido: $mode");
        }
        $this->mode = $mode;
    }

    private function provider(): DistanceProvider
    {
        if ($this->mode === 'vial') {
            return $this->roadProvider;
        }

        return new GeodesicDistanceProvider();
    }

    public function run(Instance $instance, AssignmentStrategy $strategy, ?array $params = null): AssignmentRun
    {
        $params = $params ?? $strategy->defaultParams();
        $start = microtime(true);

        $distances = $this->provider()->build($instance);
        $assignment = $strategy->assign($instance, $distances, $params);

        $sequenced = $this->sequencer->sequence($instance, $distances, $assignment);
        $metrics = $this->evaluator->evaluate($instance, $distances, $assignment, $sequenced, $strategy->family());
        $metrics['M-11'] = round(microtime(true) - $start, 6);
        $metrics['M-12'] = $distances->projection;

        return AssignmentRun::create([
            'strategy' => $strategy->name(),
            'family' => $strategy->family(),
            'params' => $params,
            'instance_seed' => $instance->seed,
            'n_packages' => $instance->nPackages,
            'distance_mode' => $distances->mode,
            'app_version' => App::version() . ':' . $strategy->name(),
            'metrics' => $metrics,
            'assignment' => $assignment,
        ]);
    }

    public function metricsFor(Instance $instance, AssignmentStrategy $strategy, array $assignment, ?array $params = null): array
    {
        $distances = $this->provider()->build($instance);
        $sequenced = $this->sequencer->sequence($instance, $distances, $assignment);

        return $this->evaluator->evaluate($instance, $distances, $assignment, $sequenced, $strategy->family());
    }
}
