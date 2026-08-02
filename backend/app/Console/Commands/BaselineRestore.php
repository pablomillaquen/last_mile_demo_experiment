<?php

namespace App\Console\Commands;

use App\Models\BenchmarkInstance;
use Illuminate\Console\Command;

class BaselineRestore extends Command
{
    protected $signature = 'baseline:restore {--path=artifacts/benchmark/benchmark.json : ruta del artefacto} {--force : reemplazar instancias existentes}';

    protected $description = 'Restaura el benchmark congelado desde el artefacto independiente (D024)';

    public function handle(): int
    {
        $path = $this->option('path');

        if (!file_exists($path)) {
            $this->error("Artefacto no encontrado: {$path}. Exporta con: php artisan baseline:export");
            return Command::FAILURE;
        }

        $payload = json_decode(file_get_contents($path), true);
        if ($payload === null || !isset($payload['instances'])) {
            $this->error("Artefacto inválido: {$path}");
            return Command::FAILURE;
        }

        if (!$this->option('force')) {
            $existing = BenchmarkInstance::count();
            if ($existing > 0) {
                $this->error("La BD tiene {$existing} instancias. Usa --force para reemplazarlas.");
                return Command::FAILURE;
            }
        } else {
            BenchmarkInstance::query()->delete();
        }

        $restored = 0;
        foreach ($payload['instances'] as $inst) {
            BenchmarkInstance::updateOrCreate(
                ['seed' => $inst['seed']],
                [
                    'n_packages' => $inst['n_packages'],
                    'distribution' => $inst['distribution'],
                    'domain' => $inst['domain'],
                    'is_calibration' => $inst['is_calibration'],
                    'deliveries' => $inst['deliveries'],
                    'depot' => $inst['depot'],
                ]
            );
            $restored++;
        }

        $this->info("Benchmark restaurado: {$restored} instancias desde {$path}");
        $this->line("Verificar con: php artisan baseline:verify");
        return Command::SUCCESS;
    }
}
