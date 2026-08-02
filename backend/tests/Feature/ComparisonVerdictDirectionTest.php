<?php

namespace Tests\Feature;

use App\Experimental\Report\ComparisonReporter;
use App\Models\AssignmentRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CA-12 / veredicto: el criterio de selección pre-registrado se aplica
 * respetando la dirección de cada métrica operacional:
 *   M-7 balance en tiempo  → menor es mejor
 *   M-8 factibilidad       → mayor es mejor
 *   M-9 costo vial         → menor es mejor
 * y la consistencia se evalúa sobre las métricas donde se reclama la ventaja
 * (≥ required de M-7/M-8/M-9 con mejora ≥ umbral).
 */
class ComparisonVerdictDirectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeRun(string $strategy, int $seed, array $metrics): AssignmentRun
    {
        return AssignmentRun::create([
            'strategy' => $strategy,
            'family' => 'x',
            'params' => [],
            'instance_seed' => $seed,
            'n_packages' => 10,
            'distance_mode' => 'vial',
            'app_version' => 'test',
            'metrics' => $metrics,
            'assignment' => [],
        ]);
    }

    public function test_verdict_respects_m8_direction_and_claims_consistency_on_improved_metrics(): void
    {
        // Baselines: BL-T y BL-C con factibilidad media 0.70 y 0.60.
        // BL-T es el mejor baseline en M-8 (mayor es mejor).
        foreach ([201, 202, 203] as $s) {
            $this->makeRun('BL-T', $s, ['M-7' => 0.20, 'M-8' => 0.70, 'M-9' => 100.0, 'M-1' => 0.0, 'M-2' => 0.0, 'M-3' => 0.0, 'M-4' => 0.0, 'M-5' => 0.0, 'M-6' => 0.0, 'M-10' => 0.0, 'M-11' => 0.0]);
            $this->makeRun('BL-C', $s, ['M-7' => 0.30, 'M-8' => 0.60, 'M-9' => 120.0, 'M-1' => 0.0, 'M-2' => 0.0, 'M-3' => 0.0, 'M-4' => 0.0, 'M-5' => 0.0, 'M-6' => 0.0, 'M-10' => 0.0, 'M-11' => 0.0]);
        }

        // Estrategia X: mejor factibilidad (+29% sobre 0.70) y menor costo (-25%),
        // pero peor balance (-100%). Reclama 2/3 métricas → cumple required.
        foreach ([201, 202, 203] as $s) {
            $this->makeRun('X-Strategy', $s, ['M-7' => 0.40, 'M-8' => 0.90, 'M-9' => 75.0, 'M-1' => 0.0, 'M-2' => 0.0, 'M-3' => 0.0, 'M-4' => 0.0, 'M-5' => 0.0, 'M-6' => 0.0, 'M-10' => 0.0, 'M-11' => 0.0]);
        }

        $reporter = new ComparisonReporter();
        $report = $reporter->build('vial');
        $verdict = $report['selection_verdict']['X-Strategy'];

        $this->assertFalse($verdict['baseline']);

        // M-8: mejora debe ser positiva (+~29%), no negativa.
        $this->assertGreaterThan(20.0, $verdict['improvements']['M-8']);
        $this->assertGreaterThan(20.0, $verdict['improvements']['M-9']);

        // Consistencia perfecta en las métricas reclamadas (3/3 instancias ganan).
        $this->assertSame(1, $verdict['consistency']['M-8']);
        $this->assertSame(1, $verdict['consistency']['M-9']);

        // El peor balance (M-7) no debe anular la consistencia de la ventaja.
        $this->assertTrue($verdict['consistent_across_instances']);
        $this->assertSame(2, $verdict['improved_operational_metrics']);
        $this->assertTrue($verdict['passes']);
    }

    public function test_strategy_worse_than_baseline_on_all_metrics_does_not_pass(): void
    {
        foreach ([201, 202, 203] as $s) {
            $this->makeRun('BL-T', $s, ['M-7' => 0.20, 'M-8' => 0.70, 'M-9' => 100.0, 'M-1' => 0.0, 'M-2' => 0.0, 'M-3' => 0.0, 'M-4' => 0.0, 'M-5' => 0.0, 'M-6' => 0.0, 'M-10' => 0.0, 'M-11' => 0.0]);
            $this->makeRun('BL-C', $s, ['M-7' => 0.30, 'M-8' => 0.60, 'M-9' => 120.0, 'M-1' => 0.0, 'M-2' => 0.0, 'M-3' => 0.0, 'M-4' => 0.0, 'M-5' => 0.0, 'M-6' => 0.0, 'M-10' => 0.0, 'M-11' => 0.0]);
            $this->makeRun('Y-Strategy', $s, ['M-7' => 0.50, 'M-8' => 0.40, 'M-9' => 150.0, 'M-1' => 0.0, 'M-2' => 0.0, 'M-3' => 0.0, 'M-4' => 0.0, 'M-5' => 0.0, 'M-6' => 0.0, 'M-10' => 0.0, 'M-11' => 0.0]);
        }

        $reporter = new ComparisonReporter();
        $verdict = $reporter->build('vial')['selection_verdict']['Y-Strategy'];

        $this->assertLessThan(0.0, $verdict['improvements']['M-8']);
        $this->assertSame(0, $verdict['improved_operational_metrics']);
        $this->assertFalse($verdict['passes']);
    }
}
