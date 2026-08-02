<?php

namespace Tests\Feature;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Distances\DistanceMatrix;
use App\Experimental\Evaluator\AssignmentEvaluator;
use App\Experimental\Sequencer\NeutralTourSequencer;
use App\Models\Package;
use App\Models\Route;
use App\Models\RoutePackage;
use App\Services\DistanceService;
use App\Services\MetricsCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluatorConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_m1_to_m6_match_spec003_on_identical_assignment(): void
    {
        $packages = Package::factory()->count(8)->create();
        $routeA = Route::create(['name' => 'Ruta A', 'route_date' => now()->format('Y-m-d')]);
        $routeB = Route::create(['name' => 'Ruta B', 'route_date' => now()->format('Y-m-d')]);

        $a = $packages->take(4);
        $b = $packages->skip(4);
        foreach ($a as $i => $pkg) {
            RoutePackage::create(['route_id' => $routeA->id, 'package_id' => $pkg->id, 'sequence' => $i + 1]);
        }
        foreach ($b as $i => $pkg) {
            RoutePackage::create(['route_id' => $routeB->id, 'package_id' => $pkg->id, 'sequence' => $i + 1]);
        }

        $depot = ['lat' => -33.045, 'lng' => -71.620];
        $deliveries = [];
        foreach ($packages as $i => $pkg) {
            $deliveries[] = [
                'id' => $i + 1,
                'lat' => (float) $pkg->latitude,
                'lng' => (float) $pkg->longitude,
            ];
        }
        $instance = new Instance(seed: 999, nPackages: 8, distribution: 'mixed', isCalibration: false, deliveries: $deliveries, depot: $depot);

        // ---- SPEC-003 (existing service) ----
        $distanceService = app(DistanceService::class);
        $distanceService->setMode('geodesic');
        $metricsService = new MetricsCalculatorService($distanceService);
        $metricsService->setDistanceMode('geodesic');

        $routeMetrics = [
            $metricsService->calculateRouteMetrics($routeA, $depot['lat'], $depot['lng']),
            $metricsService->calculateRouteMetrics($routeB, $depot['lat'], $depot['lng']),
        ];
        $global = $metricsService->calculateGlobalIndicators($routeMetrics, $packages, $depot['lat'], $depot['lng']);

        // ---- Evaluador SPEC-010 (geodésico, mismo dominio) ----
        $matrix = DistanceMatrix::geodesic($instance);
        $assignment = [
            'A' => array_slice($instance->ids(), 0, 4),
            'B' => array_slice($instance->ids(), 4, 4),
        ];
        $sequencer = new NeutralTourSequencer();
        $evaluator = new AssignmentEvaluator($sequencer);
        $sequenced = $sequencer->sequence($instance, $matrix, $assignment);
        $metrics = $evaluator->evaluate($instance, $matrix, $assignment, $sequenced, 'baseline');

        // M-2 separación mínima entre clusters
        $this->assertEqualsWithDelta($global['inter_cluster_min_distance_km'], $metrics['M-2'], 0.01, 'M-2 (min inter-cluster)');
        // M-3 balance_index
        $this->assertEqualsWithDelta($global['balance_index'], $metrics['M-3'], 0.01, 'M-3 (balance index)');
        // M-5 distancia media al depósito
        $this->assertEqualsWithDelta($global['distancia_promedio_general_km'], $metrics['M-5'], 0.01, 'M-5 (avg to warehouse)');
        // M-4 distancia media al centroide (agregada ponderada)
        $specAvgCentroid = ($routeMetrics[0]['avg_distance_to_centroid_km'] * 4 + $routeMetrics[1]['avg_distance_to_centroid_km'] * 4) / 8;
        $this->assertEqualsWithDelta($specAvgCentroid, $metrics['M-4'], 0.01, 'M-4 (avg to centroid)');
        // M-1 radio de cluster (media de radios por ruta)
        $specAvgRadius = ($routeMetrics[0]['cluster_radius_km'] + $routeMetrics[1]['cluster_radius_km']) / 2;
        $this->assertEqualsWithDelta($specAvgRadius, $metrics['M-1'], 0.01, 'M-1 (cluster radius)');
    }
}
