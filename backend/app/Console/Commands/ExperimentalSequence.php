<?php

namespace App\Console\Commands;

use App\Experimental\Benchmark\FrozenAssignments;
use App\Experimental\Distances\DistanceProvider;
use App\Experimental\Distances\GeodesicDistanceProvider;
use App\Experimental\Report\SequencingReporter;
use App\Experimental\Runner\SequencingRunner;
use App\Experimental\Sequencer\SequencerRegistry;
use App\Models\SequencingRun;
use Illuminate\Console\Command;

class ExperimentalSequence extends Command
{
    protected $signature = 'experimental:sequence
                            {--mode=vial : geodesic|vial}
                            {--sequencers= : lista separada por comas (default: todos los del registro)}
                            {--verify-determinism : ejecuta dos veces en memoria y verifica resultados idénticos; no persiste}
                            {--show : mostrar tabla resumen en consola}';

    protected $description = 'Ejecuta secuenciadores sobre las asignaciones B3 congeladas y persiste corridas + reporte (SPEC-011 H2)';

    public function __construct(private SequencerRegistry $registry)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $mode = $this->option('mode');
        if (!in_array($mode, ['geodesic', 'vial'], true)) {
            $this->error("Modo inválido: {$mode}");

            return Command::FAILURE;
        }

        $names = $this->resolveSequencerNames();
        if ($names === null) {
            return Command::FAILURE;
        }

        if (!$this->option('verify-determinism') && !in_array('BL-S', $names, true)) {
            $this->error('La corrida persistida debe incluir BL-S (baseline).');

            return Command::FAILURE;
        }

        try {
            $assignments = new FrozenAssignments();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        }
        $rows = $assignments->rowsBySeed();

        $provider = $mode === 'vial' ? app(DistanceProvider::class) : new GeodesicDistanceProvider();
        $runner = new SequencingRunner($provider, $this->registry);

        if ($this->option('verify-determinism')) {
            $first = $runner->run($rows, $names);
            $second = $runner->run($rows, $names);
            $mismatches = $this->compareDeterminism($first['results'], $second['results']);

            if ($mismatches !== []) {
                foreach (array_slice($mismatches, 0, 10) as $mismatch) {
                    $this->error($mismatch);
                }
                $this->error('Determinismo FALLA: ' . count($mismatches) . ' diferencias entre ejecuciones.');

                return Command::FAILURE;
            }

            $count = count($names) * count($rows);
            $this->info("Determinismo OK: {$count} corridas idénticas en dos ejecuciones (tours, métricas M-1..M-10 y diagnóstico; M-11 tiempo excluido).");

            return Command::SUCCESS;
        }

        $run = $runner->run($rows, $names);
        $artifactSha = $assignments->sha256();
        $persisted = 0;

        foreach ($run['results'] as $name => $bySeed) {
            foreach ($bySeed as $seed => $data) {
                SequencingRun::updateOrCreate(
                    [
                        'sequencer' => $name,
                        'instance_seed' => (int) $seed,
                        'distance_mode' => $mode,
                    ],
                    [
                        'method' => $data['method'],
                        'params' => $data['params'],
                        'n_packages' => $data['n_packages'],
                        'assignment_artifact_sha256' => $artifactSha,
                        'assignment_row_sha256' => $data['assignment_row_sha256'],
                        'metrics' => $data['metrics'],
                        'search' => $data['search'],
                        'tours_sha256' => $data['tours_sha256'],
                    ]
                );
                $persisted++;
            }
        }

        $reporter = new SequencingReporter($this->registry);
        $report = $reporter->build($mode, $names, $assignments, [
            'elapsed_seconds' => $run['elapsed_seconds'],
            'runs_persisted' => $persisted,
        ]);
        $path = $reporter->persist($report, $mode);

        $this->info("Corridas persistidas: {$persisted} (sequencing_runs).");
        $this->info("Reporte persistido en storage/app/experimental/{$path}");

        if ($this->option('show')) {
            $this->renderTable($report);
        }

        return Command::SUCCESS;
    }

    /** @return array<int, string>|null */
    private function resolveSequencerNames(): ?array
    {
        $option = trim((string) $this->option('sequencers'));
        $names = $option === ''
            ? array_keys($this->registry->all())
            : array_values(array_filter(array_map('trim', explode(',', $option))));

        if ($names === []) {
            $this->error('No hay secuenciadores seleccionados.');

            return null;
        }

        foreach ($names as $name) {
            if (!$this->registry->has($name)) {
                $this->error("Secuenciador desconocido: {$name}");

                return null;
            }
        }

        return $names;
    }

    /** @return array<int, string> */
    private function compareDeterminism(array $first, array $second): array
    {
        $mismatches = [];
        foreach ($first as $name => $bySeed) {
            foreach ($bySeed as $seed => $data) {
                $other = $second[$name][$seed] ?? null;
                if ($other === null) {
                    $mismatches[] = "{$name} seed {$seed}: ausente en segunda ejecución";
                    continue;
                }
                if ($data['tours_sha256'] !== $other['tours_sha256']) {
                    $mismatches[] = "{$name} seed {$seed}: tours_sha256 distinto";
                }
                if ($data['search'] !== $other['search']) {
                    $mismatches[] = "{$name} seed {$seed}: diagnóstico de búsqueda distinto";
                }
                $metricsA = $data['metrics'];
                $metricsB = $other['metrics'];
                unset($metricsA['M-11'], $metricsB['M-11']);
                if ($metricsA !== $metricsB) {
                    $mismatches[] = "{$name} seed {$seed}: métricas M-1..M-10 distintas";
                }
            }
        }

        return $mismatches;
    }

    private function renderTable(array $report): void
    {
        $rows = [];
        foreach ($report['strategies'] as $name => $data) {
            $verdict = $report['selection_verdict'][$name] ?? [];
            $agg = $data['aggregates'];
            $search = $report['search_diagnostics'][$name] ?? [];
            $term = '—';
            if (($search['applicable'] ?? false) === true) {
                $totals = $search['totals'] ?? [];
                $term = sprintf(
                    'conv:%d pass:%d eval:%d',
                    $totals['converged'] ?? 0,
                    $totals['max_passes'] ?? 0,
                    $totals['max_evaluations'] ?? 0
                );
            }
            $rows[] = [
                $name,
                isset($agg['M-7']['mean']) ? number_format($agg['M-7']['mean'], 4) : '—',
                isset($agg['M-8']['mean']) ? number_format($agg['M-8']['mean'], 4) : '—',
                isset($agg['M-9']['mean']) ? number_format($agg['M-9']['mean'], 4) : '—',
                isset($agg['M-11']['mean']) ? number_format($agg['M-11']['mean'], 6) : '—',
                $term,
                ($verdict['baseline'] ?? false) ? 'baseline' : (($verdict['passes'] ?? false) ? 'SÍ' : 'no'),
            ];
        }

        $this->table(
            ['Secuenciador', 'M-7 mean', 'M-8 mean', 'M-9 mean', 'M-11 mean (s)', 'Terminación', 'Pasa criterio?'],
            $rows
        );
    }
}
