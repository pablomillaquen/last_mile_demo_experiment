<?php

namespace App\Console\Commands;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Models\BenchmarkInstance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExperimentalBenchmark extends Command
{
    protected $signature = 'experimental:benchmark
                            {--seed= : seed específica (genera solo esa instancia)}
                            {--n= : n_packages (solo con --seed)}
                            {--distribution= : concentrada|dispersed|mixed|very_dispersed (solo con --seed)}
                            {--force : reemplazar instancias existentes}';

    protected $description = 'Genera el benchmark congelado de SPEC-010 (10 de comparación + 3 de calibración)';

    public function handle(): int
    {
        $generator = new InstanceGenerator();

        if ($seed = $this->option('seed')) {
            $n = (int) $this->option('n');
            $distribution = $this->option('distribution');
            if ($n < 1 || !$distribution) {
                $this->error('Con --seed se requieren --n y --distribution.');
                return Command::FAILURE;
            }
            $this->persist($generator, (int) $seed, $n, $distribution, false, (bool) $this->option('force'));

            return Command::SUCCESS;
        }

        $created = 0;
        foreach (FrozenBenchmark::COMPARISON as $seed => [$n, $dist]) {
            $this->persist($generator, $seed, $n, $dist, false, (bool) $this->option('force'));
            $created++;
        }
        foreach (FrozenBenchmark::CALIBRATION as $seed => [$n, $dist]) {
            $this->persist($generator, $seed, $n, $dist, true, (bool) $this->option('force'));
            $created++;
        }

        $this->newLine();
        $this->info("Benchmark congelado: {$created} instancias (10 comparación + 3 calibración excluidas).");

        return Command::SUCCESS;
    }

    private function persist(InstanceGenerator $generator, int $seed, int $n, string $distribution, bool $isCalibration, bool $force): void
    {
        if (!$force && BenchmarkInstance::where('seed', $seed)->exists()) {
            $this->line("Seed {$seed} ya existe — omitida (usa --force para regenerar).");
            return;
        }

        $instance = $generator->generate($seed, $n, $distribution, $isCalibration);

        BenchmarkInstance::updateOrCreate(
            ['seed' => $seed],
            [
                'n_packages' => $instance->nPackages,
                'distribution' => $instance->distribution,
                'domain' => $instance->domain,
                'is_calibration' => $instance->isCalibration,
                'deliveries' => $instance->deliveries,
                'depot' => $instance->depot,
            ]
        );

        $this->line("Seed {$seed}: {$n} paquetes, {$distribution}" . ($isCalibration ? ' [calibración]' : ''));
    }
}
