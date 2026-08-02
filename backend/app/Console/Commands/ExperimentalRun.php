<?php

namespace App\Console\Commands;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Experimental\Runner\AssignmentRunner;
use App\Experimental\Strategies\StrategyRegistry;
use App\Models\BenchmarkInstance;
use Illuminate\Console\Command;

class ExperimentalRun extends Command
{
    protected $signature = 'experimental:run
                            {--strategy=all : nombre de estrategia o all}
                            {--seed= : seed específica (default: las 10 de comparación)}
                            {--include-calibration : incluir las 3 instancias de calibración}
                            {--mode=geodesic : geodesic|vial}
                            {--force : reemplazar corridas existentes (misma strategy+seed)}';

    protected $description = 'Ejecuta el grid estrategia × instancia y persiste corridas (SPEC-010)';

    public function __construct(
        private StrategyRegistry $registry,
        private AssignmentRunner $runner,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $strategyNames = $this->option('strategy') === 'all'
            ? array_keys($this->registry->all())
            : [$this->option('strategy')];

        foreach ($strategyNames as $name) {
            if (!$this->registry->has($name)) {
                $this->error("Estrategia desconocida: $name");
                return Command::FAILURE;
            }
        }

        $seeds = $this->resolveSeeds();
        if ($seeds === []) {
            $this->error('No hay instancias para ejecutar. Genera el benchmark con experimental:benchmark.');
            return Command::FAILURE;
        }

        $generator = new InstanceGenerator();
        $force = (bool) $this->option('force');
        $mode = $this->option('mode');

        $total = 0;
        foreach ($strategyNames as $name) {
            $strategy = $this->registry->make($name);
            foreach ($seeds as $seed) {
                $stored = BenchmarkInstance::where('seed', $seed)->first();
                if ($stored === null) {
                    $this->warn("Seed {$seed} no está en el benchmark — omitida.");
                    continue;
                }

                $instance = new Instance(
                    seed: $stored->seed,
                    nPackages: $stored->n_packages,
                    distribution: $stored->distribution,
                    isCalibration: (bool) $stored->is_calibration,
                    deliveries: $stored->deliveries,
                    depot: $stored->depot,
                    domain: $stored->domain,
                );

                if (!$force && $this->existingRun($name, $seed, $mode)) {
                    $this->line("{$name} × seed {$seed} ya corre en {$mode} — omitida (--force para re-ejecutar).");
                    continue;
                }

                if ($force) {
                    \App\Models\AssignmentRun::where('strategy', $name)
                        ->where('instance_seed', $seed)
                        ->where('distance_mode', $mode)
                        ->delete();
                }

                $this->runner->setMode($mode);
                $run = $this->runner->run($instance, $strategy);
                $total++;
                $this->line(sprintf(
                    '%-20s × seed %d [%s] → M-9=%.2f km, M-3=%.4f, M-10=%.4f',
                    $name,
                    $seed,
                    $run->distance_mode,
                    $run->metrics['M-9'],
                    $run->metrics['M-3'],
                    $run->metrics['M-10'],
                ));
            }
        }

        $this->newLine();
        $this->info("Corridas persistidas: {$total}.");

        return Command::SUCCESS;
    }

    private function resolveSeeds(): array
    {
        if ($seed = $this->option('seed')) {
            return [(int) $seed];
        }

        if ($this->option('include-calibration')) {
            return FrozenBenchmark::allSeeds();
        }

        return FrozenBenchmark::comparisonSeeds();
    }

    private function existingRun(string $strategy, int $seed, string $mode): bool
    {
        return \App\Models\AssignmentRun::where('strategy', $strategy)
            ->where('instance_seed', $seed)
            ->where('distance_mode', $mode)
            ->exists();
    }
}
