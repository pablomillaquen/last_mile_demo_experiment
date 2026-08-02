<?php

namespace App\Experimental\Report;

use App\Models\AssignmentRun;
use Illuminate\Support\Facades\Storage;

/**
 * RF-8 / T030: reporte comparativo con métricas agregadas (media, mediana,
 * desviación) por estrategia, anclas BL-T/BL-C y aplicación del criterio de
 * selección pre-registrado (config('experimental.selection')).
 *
 * El veredicto es mecánico (CA-12): no interpreta, aplica el umbral y el
 * porcentaje de consistencia fijados antes de la corrida.
 */
class ComparisonReporter
{
    private const METRICS = ['M-1', 'M-2', 'M-3', 'M-4', 'M-5', 'M-6', 'M-7', 'M-8', 'M-9', 'M-10', 'M-11'];

    private const OPERATIONAL = ['M-7', 'M-8', 'M-9'];

    /**
     * Dirección de mejora por métrica operacional (spec.md §9):
     * - M-7 balance en tiempo: CV de duraciones → menor es mejor.
     * - M-8 factibilidad: proporción de rutas dentro del presupuesto → mayor es mejor.
     * - M-9 costo vial del tour → menor es mejor.
     */
    private const METRIC_DIRECTION = [
        'M-7' => 'lower',
        'M-8' => 'higher',
        'M-9' => 'lower',
    ];

    /**
     * @param array<string, string> $strategyFamilies name => family
     */
    public function build(string $distanceMode = 'geodesic', array $strategyFamilies = []): array
    {
        $runs = AssignmentRun::where('distance_mode', $distanceMode)->get();
        $byStrategy = $runs->groupBy('strategy');

        $report = [
            'schema' => 'SPEC-010 comparison report v1',
            'generated_at' => now()->toIso8601String(),
            'distance_mode' => $distanceMode,
            'selection_criterion' => config('experimental.selection'),
            'strategies' => [],
            'selection_verdict' => null,
        ];

        $report['projection_evidence'] = $this->projectionEvidence($runs);

        foreach ($byStrategy as $name => $strategyRuns) {
            $family = $strategyFamilies[$name] ?? ($strategyRuns->first()->family ?? 'unknown');
            $report['strategies'][$name] = [
                'family' => $family,
                'n_instances' => $strategyRuns->count(),
                'aggregates' => $this->aggregates($strategyRuns),
                'by_instance' => $strategyRuns->mapWithKeys(fn($r) => [
                    (string) $r->instance_seed => $r->metrics,
                ])->all(),
            ];
        }

        $report['selection_verdict'] = $this->selectionVerdict($report['strategies']);

        return $report;
    }

    /**
     * Evidencia de proyección vial (M-12, D023) por instancia: estadísticas de
     * distancia de proyección (media, mediana, máximo, P95) y fracción de puntos
     * proyectados. Es independiente de la estrategia (misma matriz por instancia),
     * por lo que se toma de cualquier corrida vial disponible.
     *
     * @param \Illuminate\Support\Collection $runs
     * @return array<int, array>
     */
    private function projectionEvidence($runs): array
    {
        $evidence = [];
        foreach ($runs as $run) {
            $seed = $run->instance_seed;
            $stats = $run->metrics['M-12'] ?? null;
            if ($stats === null) {
                continue;
            }
            if (!isset($evidence[$seed])) {
                $evidence[$seed] = [
                    'n_packages' => $run->n_packages,
                    'mean_m' => $stats['mean_m'],
                    'median_m' => $stats['median_m'],
                    'max_m' => $stats['max_m'],
                    'p95_m' => $stats['p95_m'],
                    'projected_ratio' => $stats['projected_ratio'],
                ];
            }
        }
        ksort($evidence);

        return $evidence;
    }

    /**
     * @return array<string, array{mean:float, median:float, stddev:float}>
     */
    private function aggregates($runs): array
    {
        $result = [];
        foreach (self::METRICS as $metric) {
            $values = $runs->map(fn($r) => (float) ($r->metrics[$metric] ?? 0.0))->all();
            $result[$metric] = [
                'mean' => round($this->mean($values), 4),
                'median' => round($this->median($values), 4),
                'stddev' => round($this->stddev($values), 4),
            ];
        }

        return $result;
    }

    /**
     * Aplica el criterio de selección pre-registrado (CA-12) por estrategia:
     * mejora media ≥ umbral sobre el mejor baseline en ≥ required de las métricas
     * operacionales Y consistencia en ≥ consistency% de instancias.
     *
     * @param array<string, array> $strategies
     */
    private function selectionVerdict(array $strategies): array
    {
        $cfg = config('experimental.selection');
        $threshold = $cfg['threshold_percent'] / 100;
        $required = (int) $cfg['required_operational_metrics'];
        $consistencyPct = $cfg['consistency_percent'] / 100;

        // Mejor baseline por métrica operacional (BL-T o BL-C), respetando la
        // dirección de cada métrica (M-8 factibilidad: mayor es mejor).
        $bestBaseline = [];
        foreach (self::OPERATIONAL as $metric) {
            $best = null;
            foreach (['BL-T', 'BL-C'] as $bl) {
                if (isset($strategies[$bl]['aggregates'][$metric]['mean'])) {
                    $mean = $strategies[$bl]['aggregates'][$metric]['mean'];
                    $best = ($best === null)
                        ? $mean
                        : ($this->isBetter($metric, $mean, $best) ? $mean : $best);
                }
            }
            $bestBaseline[$metric] = $best;
        }

        $results = [];
        foreach ($strategies as $name => $data) {
            if ($name === 'BL-T' || $name === 'BL-C') {
                $results[$name] = ['baseline' => true];
                continue;
            }

            $improvedMetrics = 0;
            $consistency = [];
            $improvements = [];
            $claimed = [];
            foreach (self::OPERATIONAL as $metric) {
                $mean = $data['aggregates'][$metric]['mean'];
                $base = $bestBaseline[$metric];
                // Si la mejor baseline es 0 (p. ej. M-7/M-8 en modo geodésico sin
                // duraciones), la métrica no aporta al criterio (no es información útil).
                if ($base == 0.0) {
                    $improvements[$metric] = null;
                    continue;
                }
                $improvement = $this->improvement($metric, $mean, $base);
                $beats = $improvement >= $threshold;

                // Consistencia: fracción de instancias donde la estrategia mejora el mejor baseline.
                $wins = 0;
                $total = count($data['by_instance']);
                foreach ($data['by_instance'] as $instanceMetrics) {
                    if ($this->isBetter($metric, (float) $instanceMetrics[$metric], $base)) {
                        $wins++;
                    }
                }
                $consistency[$metric] = $total > 0 ? $wins / $total : 0.0;

                if ($beats) {
                    $improvedMetrics++;
                    // La consistencia se exige sobre las métricas donde se reclama la
                    // ventaja (spec.md §Criterio de Selección: "la ventaja debe
                    // mantenerse en la mayoría de las instancias").
                    $claimed[] = $metric;
                }

                $improvements[$metric] = round($improvement * 100, 2);
            }

            // La consistencia global se evalúa sobre las métricas reclamadas; sin
            // ninguna ventaja reclamada no hay consistencia que exigir.
            $consistent = $claimed === [] ? false : min(array_map(fn($m) => $consistency[$m], $claimed)) >= $consistencyPct;
            $passes = $improvedMetrics >= $required && $consistent;

            $results[$name] = [
                'baseline' => false,
                'improved_operational_metrics' => $improvedMetrics,
                'required_operational_metrics' => $required,
                'improvements' => $improvements,
                'consistency' => $consistency,
                'consistent_across_instances' => $consistent,
                'passes' => $passes,
            ];
        }

        return $results;
    }

    /**
     * Persiste el reporte en storage/app/experimental/reports/.
     *
     * @return string ruta relativa del artefacto
     */
    public function persist(array $report, string $distanceMode = 'geodesic'): string
    {
        $path = "reports/comparison_{$distanceMode}_{$this->timestamp()}.json";
        Storage::disk('experimental')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $path;
    }

    private function timestamp(): string
    {
        return now()->format('Ymd_His');
    }

    private function mean(array $values): float
    {
        if ($values === []) {
            return 0.0;
        }

        return array_sum($values) / count($values);
    }

    /**
     * ¿Es $a mejor que $b para la métrica, según su dirección?
     */
    private function isBetter(string $metric, float $a, float $b): bool
    {
        return self::METRIC_DIRECTION[$metric] === 'higher' ? $a > $b : $a < $b;
    }

    /**
     * Mejora relativa (en fracción) de $mean sobre la baseline $base,
     * positiva cuando la estrategia es mejor para esa métrica.
     */
    private function improvement(string $metric, float $mean, float $base): float
    {
        return self::METRIC_DIRECTION[$metric] === 'higher'
            ? ($mean - $base) / $base
            : ($base - $mean) / $base;
    }

    private function median(array $values): float
    {
        $n = count($values);
        if ($n === 0) {
            return 0.0;
        }
        sort($values, SORT_NUMERIC);
        $mid = intdiv($n, 2);
        if ($n % 2 === 1) {
            return $values[$mid];
        }

        return ($values[$mid - 1] + $values[$mid]) / 2;
    }

    private function stddev(array $values): float
    {
        $n = count($values);
        if ($n === 0) {
            return 0.0;
        }
        $mean = $this->mean($values);
        $sum = 0.0;
        foreach ($values as $v) {
            $sum += ($v - $mean) ** 2;
        }

        return sqrt($sum / $n);
    }
}
