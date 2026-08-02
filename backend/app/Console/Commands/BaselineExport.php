<?php

namespace App\Console\Commands;

use App\Models\BenchmarkInstance;
use Illuminate\Console\Command;

class BaselineExport extends Command
{
    protected $signature = 'baseline:export {--path=artifacts/benchmark/benchmark.json : ruta del artefacto}';

    protected $description = 'Exporta el benchmark congelado como artefacto independiente (D024)';

    public function handle(): int
    {
        $instances = BenchmarkInstance::orderBy('seed')->get();

        if ($instances->isEmpty()) {
            $this->error('No hay instancias de benchmark en la BD. Genera primero con experimental:benchmark.');
            return Command::FAILURE;
        }

        $path = $this->option('path');
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $payload = [
            'spec' => 'SPEC-010 benchmark congelado (D016, D021, D024)',
            'exported_at' => now()->toISOString(),
            'version' => 1,
            'instances' => $instances->map(function (BenchmarkInstance $i) {
                return [
                    'seed' => $i->seed,
                    'n_packages' => $i->n_packages,
                    'distribution' => $i->distribution,
                    'domain' => $i->domain,
                    'is_calibration' => $i->is_calibration,
                    'deliveries' => $i->deliveries,
                    'depot' => $i->depot,
                ];
            })->values()->all(),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        file_put_contents($path, $json);

        $hash = hash_file('sha256', $path);
        file_put_contents($path . '.sha256', $hash . "  " . basename($path) . "\n");

        $this->info("Benchmark exportado: {$path}");
        $this->info("Instancias: {$instances->count()}");
        $this->line("SHA-256: {$hash}");
        $this->line("Verificar con: php artisan baseline:verify");

        return Command::SUCCESS;
    }
}