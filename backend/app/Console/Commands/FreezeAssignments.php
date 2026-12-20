<?php

namespace App\Console\Commands;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Models\AssignmentRun;
use Illuminate\Console\Command;

class FreezeAssignments extends Command
{
    protected $signature = 'experimental:freeze-assignments
                            {--strategy=B3-NearestNeighbor : estrategia cuya asignación se congela}
                            {--mode=vial : modo de distancia}
                            {--path=artifacts/assignments/b3_nearest_neighbor_vial.json : ruta del artefacto}
                            {--verify : verificar la BD contra el artefacto congelado sin exportar}
                            {--force : sobrescribir un artefacto existente}';

    protected $description = 'Extrae y congela las asignaciones de una estrategia desde assignment_runs (SPEC-011 H0, D024)';

    public function handle(): int
    {
        $path = $this->resolvePath($this->option('path'));
        $strategy = $this->option('strategy');
        $mode = $this->option('mode');

        if ($this->option('verify')) {
            return $this->verify($strategy, $mode, $path);
        }

        if (file_exists($path) && !$this->option('force')) {
            $this->error("El artefacto ya existe: {$path}");
            $this->line('Usa --verify para comprobar la integridad o --force para regenerarlo.');

            return Command::FAILURE;
        }

        $seeds = FrozenBenchmark::comparisonSeeds();
        $rows = $this->loadRows($strategy, $mode, $seeds, $errors);
        if ($rows === null) {
            foreach ($errors as $error) {
                $this->error($error);
            }

            return Command::FAILURE;
        }

        $payload = [
            'schema' => 'SPEC-011 frozen assignments v1',
            'spec' => 'SPEC-011 H0 (D024) — asignación congelada como entrada experimental',
            'generated_at' => now()->toISOString(),
            'source' => [
                'table' => 'assignment_runs',
                'strategy' => $strategy,
                'distance_mode' => $mode,
                'instance_seeds' => $seeds,
                'rows' => count($rows),
            ],
            'rows' => $rows,
        ];
        $payload['integrity'] = [
            'rows_count' => count($rows),
            'rows_sha256' => $this->rowsDigest($rows),
        ];

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        file_put_contents($path, $json);

        $hash = hash_file('sha256', $path);
        file_put_contents($path . '.sha256', $hash . '  ' . basename($path) . "\n");

        $this->info("Asignaciones congeladas: {$path}");
        $this->line('Filas: ' . count($rows) . ' (seeds ' . implode(', ', $seeds) . ')');
        $this->line("SHA-256 artefacto: {$hash}");
        $this->line('SHA-256 filas (rows_sha256): ' . $payload['integrity']['rows_sha256']);

        // Post-escritura: verificar que la BD no cambió y coincide con el artefacto.
        return $this->verify($strategy, $mode, $path);
    }

    private function verify(string $strategy, string $mode, string $path): int
    {
        if (!file_exists($path)) {
            $this->error("Artefacto no encontrado: {$path}");

            return Command::FAILURE;
        }

        $hashFile = $path . '.sha256';
        if (!file_exists($hashFile)) {
            $this->error("Falta el sidecar de hash: {$hashFile}");

            return Command::FAILURE;
        }

        $registered = trim(explode(' ', (string) file_get_contents($hashFile))[0]);
        $actual = hash_file('sha256', $path);
        if (!hash_equals($registered, $actual)) {
            $this->error("Integridad del artefacto FALLA: hash actual {$actual} != registrado {$registered}");

            return Command::FAILURE;
        }
        $this->info('Integridad del artefacto OK (SHA-256).');

        $payload = json_decode((string) file_get_contents($path), true);
        if (!is_array($payload) || !isset($payload['rows']) || !is_array($payload['rows'])) {
            $this->error("Artefacto inválido: {$path}");

            return Command::FAILURE;
        }

        if (($payload['source']['strategy'] ?? null) !== $strategy || ($payload['source']['distance_mode'] ?? null) !== $mode) {
            $this->error('El artefacto corresponde a otra estrategia o modo de distancia.');

            return Command::FAILURE;
        }

        foreach ($payload['rows'] as $row) {
            $storedHash = $row['row_sha256'] ?? null;
            unset($row['row_sha256']);
            if ($storedHash !== hash('sha256', $this->canonicalJson($row))) {
                $this->error('Fila con row_sha256 inválido (seed ' . ($row['instance_seed'] ?? '?') . ').');

                return Command::FAILURE;
            }
        }

        $expectedDigest = $payload['integrity']['rows_sha256'] ?? null;
        if ($expectedDigest !== $this->rowsDigest($payload['rows'])) {
            $this->error('rows_sha256 no coincide con el contenido de las filas.');

            return Command::FAILURE;
        }

        $seeds = FrozenBenchmark::comparisonSeeds();
        $artifactSeeds = array_map(fn ($row) => (int) $row['instance_seed'], $payload['rows']);
        $sortedArtifactSeeds = $artifactSeeds;
        sort($sortedArtifactSeeds);
        if ($sortedArtifactSeeds !== $seeds) {
            $this->error('Las seeds del artefacto no son las 10 instancias de comparación del benchmark congelado.');

            return Command::FAILURE;
        }

        $dbRows = $this->loadRows($strategy, $mode, $seeds, $errors);
        if ($dbRows === null) {
            foreach ($errors as $error) {
                $this->error($error);
            }

            return Command::FAILURE;
        }

        $dbBySeed = collect($dbRows)->keyBy('instance_seed');
        foreach ($payload['rows'] as $artifactRow) {
            $dbRow = $dbBySeed->get((int) $artifactRow['instance_seed']);
            if ($dbRow === null) {
                $this->error('Asignación ausente en BD para seed ' . $artifactRow['instance_seed']);

                return Command::FAILURE;
            }
            if ($dbRow['run_id'] !== $artifactRow['run_id'] || $dbRow['row_sha256'] !== $artifactRow['row_sha256']) {
                $this->error('La BD difiere del artefacto congelado en seed ' . $artifactRow['instance_seed']);

                return Command::FAILURE;
            }
        }

        $this->info('Verificación OK: ' . count($payload['rows']) . " asignaciones {$strategy} ({$mode}) idénticas a assignment_runs.");

        return Command::SUCCESS;
    }

    private function loadRows(string $strategy, string $mode, array $seeds, ?array &$errors = []): ?array
    {
        $errors = [];

        $runs = AssignmentRun::where('strategy', $strategy)
            ->where('distance_mode', $mode)
            ->whereIn('instance_seed', $seeds)
            ->orderBy('instance_seed')
            ->get();

        $duplicates = $runs->groupBy('instance_seed')->filter(fn ($group) => $group->count() > 1)->keys();
        if ($duplicates->isNotEmpty()) {
            $errors[] = 'Corridas duplicadas para seeds: ' . $duplicates->implode(', ');

            return null;
        }

        $foundSeeds = $runs->pluck('instance_seed')->map(fn ($seed) => (int) $seed)->sort()->values()->all();
        $expectedSeeds = collect($seeds)->map(fn ($seed) => (int) $seed)->sort()->values()->all();
        if ($foundSeeds !== $expectedSeeds) {
            $errors[] = 'Seeds encontradas (' . implode(', ', $foundSeeds) . ') no coinciden con las esperadas (' . implode(', ', $expectedSeeds) . ').';

            return null;
        }

        $rows = [];
        foreach ($runs as $run) {
            $assignment = $run->assignment;
            if (!is_array($assignment) || $assignment === []) {
                $errors[] = "Seed {$run->instance_seed}: asignación vacía o inválida.";

                return null;
            }

            $assignedPackages = array_sum(array_map(
                fn ($route) => is_array($route) ? count($route) : 0,
                $assignment
            ));
            if ($assignedPackages !== (int) $run->n_packages) {
                $errors[] = "Seed {$run->instance_seed}: paquetes asignados ({$assignedPackages}) != n_packages ({$run->n_packages}).";

                return null;
            }

            $row = [
                'run_id' => $run->id,
                'strategy' => $run->strategy,
                'family' => $run->family,
                'params' => $run->params,
                'instance_seed' => (int) $run->instance_seed,
                'n_packages' => (int) $run->n_packages,
                'distance_mode' => $run->distance_mode,
                'app_version' => $run->app_version,
                'created_at' => optional($run->created_at)->toISOString(),
                'updated_at' => optional($run->updated_at)->toISOString(),
                'metrics' => $run->metrics,
                'assignment' => $assignment,
            ];
            $row['row_sha256'] = hash('sha256', $this->canonicalJson($row));
            $rows[] = $row;
        }

        return $rows;
    }

    private function rowsDigest(array $rows): string
    {
        $digestRows = array_map(fn ($row) => [
            'instance_seed' => $row['instance_seed'],
            'run_id' => $row['run_id'],
            'row_sha256' => $row['row_sha256'],
        ], $rows);

        return hash('sha256', $this->canonicalJson($digestRows));
    }

    private function canonicalJson(array $data): string
    {
        return (string) json_encode($this->normalize($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function normalize(array $data): array
    {
        if (array_is_list($data)) {
            return array_map(fn ($value) => is_array($value) ? $this->normalize($value) : $value, $data);
        }

        ksort($data);

        return array_map(fn ($value) => is_array($value) ? $this->normalize($value) : $value, $data);
    }

    private function resolvePath(string $path): string
    {
        return str_starts_with($path, '/') ? $path : base_path($path);
    }
}
