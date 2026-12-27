<?php

namespace App\Experimental\Report;

use App\Experimental\Benchmark\FrozenAssignments;
use App\Experimental\Sequencer\SequencerRegistry;
use App\Models\SequencingRun;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Reporte comparativo de secuenciadores SPEC-011 (H2, T015/T016).
 *
 * Aplica mecánicamente el criterio pre-registrado y congelado
 * `experimental.sequencer_selection` (h2-criterion.md, 2026-12-26) sobre las
 * corridas persistidas en `sequencing_runs`, e incluye el diagnóstico de
 * búsqueda por ruta, trazabilidad a las asignaciones congeladas y el schema
 * compatible con la infraestructura de observabilidad de SPEC-012.
 */
class SequencingReporter
{
    private const METRICS = ['M-1', 'M-2', 'M-3', 'M-4', 'M-5', 'M-6', 'M-7', 'M-8', 'M-9', 'M-10', 'M-11'];

    private const METRIC_DIRECTION = [
        'M-7' => 'lower',
        'M-8' => 'higher',
        'M-9' => 'lower',
    ];

    private const METRIC_ROLE = [
        'M-7' => 'secondary',
        'M-8' => 'guard',
        'M-9' => 'primary',
        'M-11' => 'informational',
    ];

    public function __construct(private SequencerRegistry $registry) {}

    /**
     * @param array<int, string> $sequencerNames
     */
    public function build(string $distanceMode, array $sequencerNames, ?FrozenAssignments $assignments = null, ?array $runSummary = null): array
    {
        $assignments ??= new FrozenAssignments();
        $criterion = config('experimental.sequencer_selection');
        $baselineName = $criterion['baseline'] ?? 'BL-S';
        $thresholdPercent = (float) $criterion['threshold_percent'];
        $consistencyPercent = (float) $criterion['consistency_percent'];
        $requiredQualifying = (int) $criterion['required_qualifying_metrics'];
        $improvementMetrics = $criterion['improvement_metrics'] ?? ['M-9', 'M-7'];

        $runs = SequencingRun::where('distance_mode', $distanceMode)
            ->whereIn('sequencer', $sequencerNames)
            ->orderBy('instance_seed')
            ->get();
        $bySequencer = $runs->groupBy('sequencer');

        $strategies = [];
        $verdicts = [];
        $searchDiagnostics = [];
        $sequencerMetadata = [];
        $baselineBySeed = [];

        foreach ($sequencerNames as $name) {
            $seqRuns = $bySequencer->get($name);
            if ($seqRuns === null || $seqRuns->isEmpty()) {
                throw new RuntimeException("No hay corridas persistidas para el secuenciador {$name} en modo {$distanceMode}.");
            }

            $metadata = $this->registry->metadata($name);
            $sequencerMetadata[$name] = $metadata;
            $isBaseline = $name === $baselineName;

            $strategies[$name] = [
                'family' => $isBaseline ? 'baseline' : 'sequencer',
                'role' => $isBaseline ? 'baseline' : 'candidate',
                'n_instances' => $seqRuns->count(),
                'aggregates' => $this->aggregates($seqRuns),
                'by_instance' => $seqRuns->mapWithKeys(fn ($run) => [
                    (string) $run->instance_seed => $run->metrics,
                ])->all(),
            ];

            if ($isBaseline) {
                foreach ($seqRuns as $run) {
                    $baselineBySeed[(int) $run->instance_seed] = $run->metrics;
                }
            }

            $searchDiagnostics[$name] = $this->searchDiagnostics($name, $isBaseline, $metadata, $seqRuns);
        }

        foreach ($sequencerNames as $name) {
            $seqRuns = $bySequencer->get($name);
            $isBaseline = $name === $baselineName;

            if ($isBaseline) {
                $verdicts[$name] = ['baseline' => true, 'passes' => false];
                continue;
            }

            $verdicts[$name] = $this->verdict(
                $seqRuns,
                $baselineBySeed,
                $thresholdPercent,
                $consistencyPercent,
                $requiredQualifying,
                $improvementMetrics
            );
        }

        $passing = [];
        foreach ($sequencerNames as $name) {
            if ($name !== $baselineName && ($verdicts[$name]['passes'] ?? false)) {
                $passing[] = $name;
            }
        }
        $summary = $this->selectionSummary($passing, $verdicts, $criterion);

        $benchmarkHash = $this->benchmarkSha256();
        $traceability = [
            'assignment_artifact' => 'backend/artifacts/assignments/b3_nearest_neighbor_vial.json',
            'assignment_artifact_sha256' => $assignments->sha256(),
            'assignment_rows_sha256' => $assignments->rowsSha256(),
            'benchmark_artifact' => 'backend/artifacts/benchmark/benchmark.json',
            'benchmark_sha256' => $benchmarkHash,
            'sequencing_runs_table' => 'sequencing_runs',
            'runs_count' => $runs->count(),
            'assignment_rows' => collect($assignments->rowsBySeed())->mapWithKeys(fn ($row, $seed) => [
                (string) $seed => [
                    'row_sha256' => $row['row_sha256'] ?? null,
                    'n_packages' => $row['n_packages'] ?? null,
                ],
            ])->all(),
            'tours_sha256' => $bySequencer->mapWithKeys(fn ($seqRuns, $name) => [
                $name => $seqRuns->mapWithKeys(fn ($run) => [
                    (string) $run->instance_seed => $run->tours_sha256,
                ])->all(),
            ])->all(),
        ];

        $criterionCompat = $criterion;
        $criterionCompat['required_operational_metrics'] = $requiredQualifying;

        return [
            'schema' => 'SPEC-011 sequencing comparison report v1',
            'generated_at' => now()->toIso8601String(),
            'distance_mode' => $distanceMode,
            'experiment' => [
                'spec' => 'SPEC-011',
                'hito' => 'H2',
                'hypothesis' => 'HYP-011-01',
                'question' => 'Manteniendo fija la asignación B3 congelada, ¿el ordenamiento intra-ruta (2-opt, Or-opt) reduce M-9 y/o mejora M-7 sin degradar M-8 respecto de BL-S?',
                'note' => 'H2 produce evidencia comparativa; la prueba/refutación formal de HYP-011-01 y el estado de KD se registran en H3/H4.',
            ],
            'benchmark' => [
                'artifact' => 'backend/artifacts/benchmark/benchmark.json',
                'sha256' => $benchmarkHash,
                'seeds' => collect($assignments->rowsBySeed())->keys()->map(fn ($s) => (int) $s)->all(),
                'mode' => $distanceMode,
                'domain' => 'valparaiso',
                'n_instances' => count($assignments->rowsBySeed()),
                'calibration_excluded' => true,
            ],
            'conditions' => [
                'assignment_strategy' => 'B3-NearestNeighbor',
                'assignment_artifact' => 'backend/artifacts/assignments/b3_nearest_neighbor_vial.json',
                'assignment_artifact_sha256' => $assignments->sha256(),
                'assignment_rows_sha256' => $assignments->rowsSha256(),
                'assignment_frozen' => true,
                'baseline_sequencer' => $baselineName,
                'metric_directions' => self::METRIC_DIRECTION,
                'metric_roles' => self::METRIC_ROLE,
                'fleet_size' => 4,
                'distance_mode' => $distanceMode,
                'sequencer_params' => collect($sequencerMetadata)->map(fn ($m) => $m['params'])->all(),
                'm11_definition' => 'Tiempo de ejecución de sequence() por instancia en segundos (costo computacional del secuenciador).',
            ],
            'selection_criterion' => $criterionCompat,
            'sequencer_metadata' => $sequencerMetadata,
            'strategies' => $strategies,
            'search_diagnostics' => $searchDiagnostics,
            'projection_evidence' => $this->projectionEvidence($assignments),
            'selection_verdict' => $verdicts,
            'selection_summary' => $summary,
            'traceability' => $traceability,
            'knowledge_debt' => [
                'note' => 'El estado formal de KD-001–KD-004 (comprobado/refutado/reducido/no analizado) se evalúa en H3/H4 (CA-6); H2 no declara estados finales.',
                'KD-001' => ['role' => 'comprobar / reducir parcialmente', 'evidence' => 'M-7/M-8/M-9 por método vs BL-S en 10 instancias (H2)'],
                'KD-002' => ['role' => 'reducir', 'evidence' => 'Efecto del secuenciador sobre la asignación fija B3 (H2); factorial asignación × secuenciador queda condicional'],
                'KD-003' => ['role' => 'no analizado', 'reason' => 'Requiere datos reales, fuera de alcance'],
                'KD-004' => ['role' => 'no analizado', 'reason' => 'Requiere otro dominio/grafo OSRM, fuera de alcance'],
            ],
            'run_summary' => $runSummary,
        ];
    }

    public function persist(array $report, string $distanceMode = 'vial'): string
    {
        $path = "reports/sequencing_{$distanceMode}_" . now()->format('Ymd_His') . '.json';
        Storage::disk('experimental')->put(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );

        return $path;
    }

    private function verdict(
        $seqRuns,
        array $baselineBySeed,
        float $thresholdPercent,
        float $consistencyPercent,
        int $requiredQualifying,
        array $improvementMetrics
    ): array {
        $metricEvaluation = [];
        $improvements = [];
        $consistency = [];
        $qualifying = [];

        foreach (['M-7', 'M-8', 'M-9'] as $metric) {
            $direction = self::METRIC_DIRECTION[$metric];
            $baseMean = $this->meanFromBaseline($baselineBySeed, $metric);
            $methodMean = $this->meanFromRuns($seqRuns, $metric);

            $improvementFraction = null;
            $improvementPercent = null;
            if ($baseMean !== null && $baseMean != 0.0) {
                $improvementFraction = $direction === 'higher'
                    ? ($methodMean - $baseMean) / $baseMean
                    : ($baseMean - $methodMean) / $baseMean;
                $improvementPercent = round($improvementFraction * 100, 2);
            }

            $instancesBetter = 0;
            $instancesNotWorse = 0;
            $total = 0;
            foreach ($seqRuns as $run) {
                $seed = (int) $run->instance_seed;
                if (!isset($baselineBySeed[$seed][$metric])) {
                    continue;
                }
                $baseValue = (float) $baselineBySeed[$seed][$metric];
                $value = (float) $run->metrics[$metric];
                $total++;
                $better = $direction === 'higher' ? $value > $baseValue : $value < $baseValue;
                if ($better) {
                    $instancesBetter++;
                }
                if ($direction === 'higher' ? $value >= $baseValue : $value <= $baseValue) {
                    $instancesNotWorse++;
                }
            }

            $consistencyFraction = $total > 0 ? $instancesBetter / $total : 0.0;
            $consistencyPercentObserved = round($consistencyFraction * 100, 2);
            $improvements[$metric] = $improvementPercent;
            $consistency[$metric] = round($consistencyFraction, 4);

            if ($metric === 'M-8') {
                $nonDegraded = $methodMean >= $baseMean;
                $metricEvaluation[$metric] = [
                    'role' => self::METRIC_ROLE[$metric],
                    'direction' => $direction,
                    'baseline_mean' => round($baseMean, 4),
                    'method_mean' => round($methodMean, 4),
                    'improvement_percent' => $improvementPercent,
                    'non_degraded' => $nonDegraded,
                    'instances_not_worse' => $instancesNotWorse,
                    'instances_total' => $total,
                ];
                continue;
            }

            $thresholdMet = $improvementFraction !== null && $improvementFraction >= ($thresholdPercent / 100);
            $consistencyMet = $consistencyFraction >= ($consistencyPercent / 100);
            $qualifies = in_array($metric, $improvementMetrics, true) && $thresholdMet && $consistencyMet;

            $metricEvaluation[$metric] = [
                'role' => self::METRIC_ROLE[$metric],
                'direction' => $direction,
                'baseline_mean' => round($baseMean, 4),
                'method_mean' => round($methodMean, 4),
                'improvement_percent' => $improvementPercent,
                'threshold_percent' => $thresholdPercent,
                'threshold_met' => $thresholdMet,
                'consistency_fraction' => round($consistencyFraction, 4),
                'consistency_percent' => $consistencyPercentObserved,
                'consistency_required_percent' => $consistencyPercent,
                'instances_better' => $instancesBetter,
                'instances_total' => $total,
                'consistency_met' => $consistencyMet,
                'qualifies' => $qualifies,
            ];

            if ($qualifies) {
                $qualifying[] = $metric;
            }
        }

        $guard = $metricEvaluation['M-8'];
        $guardOk = (bool) $guard['non_degraded'];
        $passes = count($qualifying) >= $requiredQualifying && $guardOk;

        return [
            'baseline' => false,
            'improved_operational_metrics' => count($qualifying),
            'required_operational_metrics' => $requiredQualifying,
            'improvements' => $improvements,
            'consistency' => $consistency,
            'consistent_across_instances' => $qualifying !== [],
            'passes' => $passes,
            'qualifying_metrics' => $qualifying,
            'qualification_count' => count($qualifying),
            'required_qualifying_metrics' => $requiredQualifying,
            'metric_evaluation' => $metricEvaluation,
            'guard' => [
                'metric' => 'M-8',
                'baseline_mean' => $guard['baseline_mean'],
                'method_mean' => $guard['method_mean'],
                'non_degraded' => $guardOk,
                'instances_not_worse' => $guard['instances_not_worse'],
                'instances_total' => $guard['instances_total'],
            ],
        ];
    }

    private function selectionSummary(array $passing, array $verdicts, array $criterion): array
    {
        $tieBreak = $criterion['tie_break'] ?? ['M-9', 'M-7'];
        $ranked = [];

        foreach ($passing as $name) {
            $m9 = $verdicts[$name]['improvements']['M-9'] ?? null;
            $m7 = $verdicts[$name]['improvements']['M-7'] ?? null;
            $ranked[$name] = [
                'M-9' => $m9 !== null ? (float) $m9 : null,
                'M-7' => $m7 !== null ? (float) $m7 : null,
            ];
        }

        if (count($passing) === 0) {
            return [
                'baseline' => $criterion['baseline'] ?? 'BL-S',
                'passing_methods' => [],
                'selected_method' => null,
                'tie' => false,
                'verdict' => 'h0_documented',
                'tie_break_order' => $tieBreak,
            ];
        }

        if (count($passing) === 1) {
            return [
                'baseline' => $criterion['baseline'] ?? 'BL-S',
                'passing_methods' => $passing,
                'selected_method' => $passing[0],
                'tie' => false,
                'verdict' => 'selected',
                'tie_break_order' => $tieBreak,
            ];
        }

        $candidates = $passing;
        foreach ($tieBreak as $metric) {
            $best = null;
            foreach ($candidates as $name) {
                $value = $ranked[$name][$metric] ?? null;
                if ($value === null) {
                    continue;
                }
                if ($best === null || $value > $best) {
                    $best = $value;
                }
            }
            if ($best === null) {
                continue;
            }
            $candidates = array_values(array_filter($candidates, fn ($name) => ($ranked[$name][$metric] ?? null) === $best));
            if (count($candidates) === 1) {
                break;
            }
        }

        if (count($candidates) === 1) {
            return [
                'baseline' => $criterion['baseline'] ?? 'BL-S',
                'passing_methods' => $passing,
                'selected_method' => $candidates[0],
                'tie' => false,
                'verdict' => 'selected',
                'tie_break_order' => $tieBreak,
            ];
        }

        return [
            'baseline' => $criterion['baseline'] ?? 'BL-S',
            'passing_methods' => $passing,
            'selected_method' => null,
            'tie' => true,
            'verdict' => 'tie',
            'tied_methods' => $candidates,
            'tie_break_order' => $tieBreak,
        ];
    }

    private function searchDiagnostics(string $name, bool $isBaseline, array $metadata, $seqRuns): array
    {
        if ($isBaseline) {
            return [
                'applicable' => false,
                'note' => 'BL-S (secuenciador neutro) no realiza búsqueda local; sin presupuesto de búsqueda.',
            ];
        }

        $params = $metadata['params'] ?? [];
        $byInstance = [];
        $totals = [
            'routes' => 0,
            'converged' => 0,
            'max_passes' => 0,
            'max_evaluations' => 0,
            'evaluations_total' => 0,
            'evaluations_max' => 0,
            'passes_total' => 0,
            'passes_max' => 0,
        ];

        foreach ($seqRuns as $run) {
            $seed = (string) $run->instance_seed;
            $routeSearch = $run->search ?? [];
            $byInstance[$seed] = [];

            foreach ($routeSearch as $routeId => $search) {
                $termination = $search['termination'] ?? 'unknown';
                $passes = (int) ($search['passes'] ?? 0);
                $evaluations = (int) ($search['evaluations'] ?? 0);
                $byInstance[$seed][(string) $routeId] = [
                    'termination' => $termination,
                    'passes' => $passes,
                    'evaluations' => $evaluations,
                ];
                $totals['routes']++;
                if (isset($totals[$termination])) {
                    $totals[$termination]++;
                }
                $totals['evaluations_total'] += $evaluations;
                $totals['evaluations_max'] = max($totals['evaluations_max'], $evaluations);
                $totals['passes_total'] += $passes;
                $totals['passes_max'] = max($totals['passes_max'], $passes);
            }
        }

        $routes = $totals['routes'];
        $totals['evaluations_mean'] = $routes > 0 ? round($totals['evaluations_total'] / $routes, 2) : 0.0;
        $totals['passes_mean'] = $routes > 0 ? round($totals['passes_total'] / $routes, 2) : 0.0;

        return [
            'applicable' => true,
            'budget' => [
                'max_passes' => $params['max_passes'] ?? null,
                'max_evaluations' => $params['max_evaluations'] ?? null,
                'segment_lengths' => $params['segment_lengths'] ?? null,
                'seed' => $params['seed'] ?? null,
            ],
            'totals' => $totals,
            'by_instance' => $byInstance,
        ];
    }

    private function projectionEvidence(FrozenAssignments $assignments): array
    {
        $evidence = [];
        foreach ($assignments->rowsBySeed() as $seed => $row) {
            $stats = $row['metrics']['M-12'] ?? null;
            if (!is_array($stats)) {
                continue;
            }
            $evidence[(string) $seed] = [
                'n_packages' => $row['n_packages'] ?? null,
                'mean_m' => $stats['mean_m'] ?? null,
                'median_m' => $stats['median_m'] ?? null,
                'max_m' => $stats['max_m'] ?? null,
                'p95_m' => $stats['p95_m'] ?? null,
                'projected_ratio' => $stats['projected_ratio'] ?? null,
            ];
        }

        return $evidence;
    }

    private function benchmarkSha256(): ?string
    {
        $hashFile = base_path('artifacts/benchmark/benchmark.json.sha256');
        if (!is_file($hashFile)) {
            return null;
        }

        return trim(explode(' ', (string) file_get_contents($hashFile))[0]);
    }

    private function aggregates($runs): array
    {
        $result = [];
        foreach (self::METRICS as $metric) {
            $values = $runs->map(fn ($run) => (float) ($run->metrics[$metric] ?? 0.0))->all();
            if ($values === []) {
                continue;
            }
            $result[$metric] = [
                'mean' => round($this->mean($values), 4),
                'median' => round($this->median($values), 4),
                'stddev' => round($this->stddev($values), 4),
            ];
        }

        return $result;
    }

    private function meanFromRuns($runs, string $metric): float
    {
        $values = [];
        foreach ($runs as $run) {
            if (isset($run->metrics[$metric])) {
                $values[] = (float) $run->metrics[$metric];
            }
        }

        return $this->mean($values);
    }

    private function meanFromBaseline(array $baselineBySeed, string $metric): ?float
    {
        $values = [];
        foreach ($baselineBySeed as $metrics) {
            if (isset($metrics[$metric])) {
                $values[] = (float) $metrics[$metric];
            }
        }

        return $values === [] ? null : $this->mean($values);
    }

    private function mean(array $values): float
    {
        if ($values === []) {
            return 0.0;
        }

        return array_sum($values) / count($values);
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
        foreach ($values as $value) {
            $sum += ($value - $mean) ** 2;
        }

        return sqrt($sum / $n);
    }
}
