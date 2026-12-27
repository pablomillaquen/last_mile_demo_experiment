<?php

namespace Tests\Feature;

use App\Experimental\Report\SequencingReporter;
use App\Experimental\Sequencer\SequencerRegistry;
use App\Models\SequencingRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SPEC-011 H2 — verificación del criterio pre-registrado v2 en
 * SequencingReporter (mecánico, sin ambigüedad de "claimed").
 */
class SequencingReporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_documents_h0_when_no_metric_reaches_threshold(): void
    {
        $this->seedMethod('BL-S', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => 100.0, 'M-11' => 0.001]);
        // Mejora M-9 5% y M-7 3.3%: ninguna alcanza 10%.
        $this->seedMethod('2-opt', fn (int $seed) => ['M-7' => 0.29, 'M-8' => 0.90, 'M-9' => 95.0, 'M-11' => 0.01]);

        $report = $this->reporter()->build('vial', ['BL-S', '2-opt']);
        $verdict = $report['selection_verdict']['2-opt'];

        $this->assertFalse($verdict['passes']);
        $this->assertSame([], $verdict['qualifying_metrics']);
        $this->assertSame('h0_documented', $report['selection_summary']['verdict']);
        $this->assertNull($report['selection_summary']['selected_method']);
    }

    public function test_reporter_qualifies_metric_with_improvement_and_consistency(): void
    {
        $this->seedMethod('BL-S', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => 100.0, 'M-11' => 0.001]);
        $this->seedMethod('2-opt', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => 80.0, 'M-11' => 0.01]);

        $report = $this->reporter()->build('vial', ['BL-S', '2-opt']);
        $verdict = $report['selection_verdict']['2-opt'];

        $this->assertTrue($verdict['passes']);
        $this->assertSame(['M-9'], $verdict['qualifying_metrics']);
        $this->assertSame('selected', $report['selection_summary']['verdict']);
        $this->assertSame('2-opt', $report['selection_summary']['selected_method']);
        $this->assertTrue($verdict['guard']['non_degraded']);
    }

    public function test_reporter_requires_consistency_for_qualifying_metric(): void
    {
        $this->seedMethod('BL-S', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => 100.0, 'M-11' => 0.001]);
        // media 20% mejor pero solo 4/10 instancias mejoran (consistencia 40% < 70%).
        $this->seedMethod('2-opt', function (int $seed) {
            $m9 = in_array($seed, [101, 102, 103, 104], true) ? 50.0 : 100.0;

            return ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => $m9, 'M-11' => 0.01];
        });

        $verdict = $this->reporter()->build('vial', ['BL-S', '2-opt'])['selection_verdict']['2-opt'];

        $this->assertFalse($verdict['passes']);
        $this->assertSame([], $verdict['qualifying_metrics']);
        $this->assertFalse($verdict['metric_evaluation']['M-9']['qualifies']);
        $this->assertTrue($verdict['metric_evaluation']['M-9']['threshold_met']);
        $this->assertFalse($verdict['metric_evaluation']['M-9']['consistency_met']);
    }

    public function test_reporter_enforces_m8_guard_even_if_improvement_qualifies(): void
    {
        $this->seedMethod('BL-S', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => 100.0, 'M-11' => 0.001]);
        $this->seedMethod('2-opt', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.80, 'M-9' => 80.0, 'M-11' => 0.01]);

        $verdict = $this->reporter()->build('vial', ['BL-S', '2-opt'])['selection_verdict']['2-opt'];

        $this->assertSame(['M-9'], $verdict['qualifying_metrics']);
        $this->assertFalse($verdict['guard']['non_degraded']);
        $this->assertFalse($verdict['passes']);
    }

    public function test_reporter_tie_break_uses_m9_then_m7(): void
    {
        $this->seedMethod('BL-S', fn (int $seed) => ['M-7' => 0.40, 'M-8' => 0.90, 'M-9' => 100.0, 'M-11' => 0.001]);
        $this->seedMethod('2-opt', fn (int $seed) => ['M-7' => 0.30, 'M-8' => 0.90, 'M-9' => 85.0, 'M-11' => 0.01]);
        $this->seedMethod('Or-opt', fn (int $seed) => ['M-7' => 0.28, 'M-8' => 0.90, 'M-9' => 85.0, 'M-11' => 0.02]);

        $report = $this->reporter()->build('vial', ['BL-S', '2-opt', 'Or-opt']);

        $this->assertSame('selected', $report['selection_summary']['verdict']);
        $this->assertSame('Or-opt', $report['selection_summary']['selected_method']);
    }

    private function reporter(): SequencingReporter
    {
        return new SequencingReporter(app(SequencerRegistry::class));
    }

    private function seedMethod(string $sequencer, callable $metricsForSeed): void
    {
        $metadata = app(SequencerRegistry::class)->metadata($sequencer);

        foreach (range(101, 110) as $seed) {
            SequencingRun::create([
                'sequencer' => $sequencer,
                'method' => $metadata['method'],
                'params' => $metadata['params'],
                'instance_seed' => $seed,
                'n_packages' => 150,
                'distance_mode' => 'vial',
                'assignment_artifact_sha256' => str_repeat('a', 64),
                'assignment_row_sha256' => hash('sha256', $sequencer . ':' . $seed),
                'metrics' => $metricsForSeed($seed),
                'search' => null,
                'tours_sha256' => hash('sha256', 'tour:' . $sequencer . ':' . $seed),
            ]);
        }
    }
}
