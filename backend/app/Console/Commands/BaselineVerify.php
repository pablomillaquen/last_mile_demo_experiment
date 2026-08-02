<?php

namespace App\Console\Commands;

use App\Models\BenchmarkInstance;
use Illuminate\Console\Command;

class BaselineVerify extends Command
{
    protected $signature = 'baseline:verify {--path=artifacts/benchmark/benchmark.json : ruta del artefacto}';

    protected $description = 'Verifica que la BD coincide con el benchmark congelado exportado (D024)';

    public function handle(): int
    {
        $path = $this->option('path');

        if (!file_exists($path)) {
            $this->error("Artefacto no encontrado: {$path}. Exporta con: php artisan baseline:export");
            return Command::FAILURE;
        }

        $hashFile = $path . '.sha256';
        if (!file_exists($hashFile)) {
            $this->warn("No existe {$hashFile} — no se puede verificar integridad del artefacto.");
            $current = null;
        } else {
            $current = trim(explode(' ', file_get_contents($hashFile))[0]);
        }

        $payload = json_decode(file_get_contents($path), true);
        if ($payload === null || !isset($payload['instances'])) {
            $this->error("Artefacto inválido: {$path}");
            return Command::FAILURE;
        }

        if ($current !== null) {
            $actual = hash_file('sha256', $path);
            if ($actual !== $current) {
                $this->error("Artifact integrity FAIL: hash actual {$actual} != registrado {$current}");
                return Command::FAILURE;
            }
            $this->info("Integridad del artefacto OK (SHA-256).");
        }

        $expected = collect($payload['instances']);
        $actualInstances = BenchmarkInstance::orderBy('seed')->get();

        if ($expected->count() !== $actualInstances->count()) {
            $this->error("Cantidad de instancias distinta: artefacto={$expected->count()} BD={$actualInstances->count()}");
            return Command::FAILURE;
        }

        $failures = 0;
        foreach ($expected as $exp) {
            $db = $actualInstances->firstWhere('seed', $exp['seed']);
            if ($db === null) {
                $this->error("Instancia seed {$exp['seed']} ausente en la BD.");
                $failures++;
                continue;
            }
            if ($db->n_packages !== $exp['n_packages']
                || $db->distribution !== $exp['distribution']
                || $db->domain !== $exp['domain']
                || $db->is_calibration !== $exp['is_calibration']
                || $db->deliveries !== $exp['deliveries']
                || $db->depot !== $exp['depot']) {
                $this->error("Instancia seed {$exp['seed']} difiere del artefacto congelado.");
                $failures++;
            }
        }

        if ($failures > 0) {
            $this->error("Verificación FALLÓ: {$failures} instancia(s) difieren.");
            return Command::FAILURE;
        }

        $this->info("Verificación OK: {$expected->count()} instancias idénticas al benchmark congelado.");
        return Command::SUCCESS;
    }
}
