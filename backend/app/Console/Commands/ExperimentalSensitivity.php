<?php

namespace App\Console\Commands;

use App\Experimental\Benchmark\Instance;
use App\Experimental\Distances\BatchRoadDistanceProvider;
use App\Experimental\Sequencer\NeutralTourSequencer;
use App\Models\AssignmentRun;
use App\Models\BenchmarkInstance;
use App\Services\OsrmClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * SPEC-010 / T035: análisis de robustez del presupuesto diario (S3).
 *
 * Re-secuencio cada asignación vial persistida (el runner guardó `assignment`)
 * con la matriz vial cacheada y computo M-8 (factibilidad = fracción de rutas
 * con duración ≤ presupuesto) para un rango de presupuestos. La duración no
 * depende del presupuesto (el tour del secuenciador neutro es fijo), por lo que
 * M-8 se puede evaluar sobre cualquier presupuesto sin re-ejecutar el grid.
 *
 * Se reportan agregados por estrategia e instancias concentradas (PI-005:
 * densidad alta cerca de la bodega).
 */
class ExperimentalSensitivity extends Command
{
    protected $signature = 'experimental:sensitivity
                            {--budgets=360,420,480,540,600,660,720 : presupuestos a evaluar (min)}
                            {--mode=vial : geodesic|vial}';

    protected $description = 'Sensibilidad de M-8 (factibilidad) al presupuesto diario (SPEC-010, T035)';

    public function handle(): int
    {
        $budgets = array_map('intval', explode(',', $this->option('budgets')));
        $mode = $this->option('mode');

        $runs = AssignmentRun::where('distance_mode', $mode)->get();
        if ($runs->isEmpty()) {
            $this->error("No hay corridas en modo {$mode}. Ejecuta experimental:run --mode={$mode} primero.");
            return Command::FAILURE;
        }

        $osrm = app(OsrmClient::class);
        $roadProvider = new BatchRoadDistanceProvider($osrm);
        $sequencer = new NeutralTourSequencer();
        $generator = new \App\Experimental\Benchmark\InstanceGenerator();

        $instances = [];
        $matrices = [];
        $byStrategy = $runs->groupBy('strategy');
        $byBudget = [];

        foreach ($budgets as $budget) {
            $byBudget[$budget] = [];
        }

        foreach ($byStrategy as $name => $strategyRuns) {
            foreach ($strategyRuns as $run) {
                $seed = (int) $run->instance_seed;
                if (!isset($instances[$seed])) {
                    $stored = BenchmarkInstance::where('seed', $seed)->first();
                    if ($stored === null) {
                        continue;
                    }
                    $instances[$seed] = new Instance(
                        seed: $stored->seed,
                        nPackages: $stored->n_packages,
                        distribution: $stored->distribution,
                        isCalibration: (bool) $stored->is_calibration,
                        deliveries: $stored->deliveries,
                        depot: $stored->depot,
                        domain: $stored->domain,
                    );
                    if ($mode === 'vial') {
                        $matrices[$seed] = $roadProvider->build($instances[$seed]);
                    }
                }

                $assignment = $run->assignment;
                $sequenced = $sequencer->sequence($instances[$seed], $matrices[$seed], $assignment);

                $durations = [];
                foreach ($sequenced as $r) {
                    if (($r['duration_min'] ?? null) !== null) {
                        $durations[] = $r['duration_min'];
                    }
                }

                foreach ($budgets as $budget) {
                    $feasible = count(array_filter($durations, fn($d) => $d <= $budget));
                    $total = count($durations);
                    $byBudget[$budget][$name][$seed] = $total > 0 ? $feasible / $total : 0.0;
                }
            }
        }

        $result = [
            'schema' => 'SPEC-010 budget sensitivity v1',
            'generated_at' => now()->toIso8601String(),
            'mode' => $mode,
            'budgets_min' => $budgets,
            'by_strategy' => [],
        ];

        foreach ($byBudget as $budget => $strategies) {
            foreach ($strategies as $name => $bySeed) {
                $values = array_values($bySeed);
                $mean = count($values) > 0 ? array_sum($values) / count($values) : 0.0;
                $result['by_strategy'][$name][$budget] = [
                    'mean' => round($mean, 4),
                    'per_instance' => $bySeed,
                ];
            }
        }

        $path = "reports/sensitivity_{$mode}_" . now()->format('Ymd_His') . '.json';
        Storage::disk('experimental')->put($path, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Sensibilidad persistida en storage/app/experimental/{$path}");

        $this->table(
            array_merge(['Estrategia'], $budgets),
            $this->renderRows($result['by_strategy'], $budgets)
        );

        return Command::SUCCESS;
    }

    private function renderRows(array $byStrategy, array $budgets): array
    {
        $rows = [];
        foreach ($byStrategy as $name => $byBudget) {
            $row = [$name];
            foreach ($budgets as $budget) {
                $row[] = isset($byBudget[$budget]['mean']) ? number_format($byBudget[$budget]['mean'], 3) : '—';
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
