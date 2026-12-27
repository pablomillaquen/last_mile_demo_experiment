<?php

namespace App\Experimental\Benchmark;

use RuntimeException;

/**
 * Carga y verifica el artefacto congelado de asignaciones B3 de SPEC-011 H0
 * (`backend/artifacts/assignments/b3_nearest_neighbor_vial.json` + `.sha256`).
 *
 * H2 usa exclusivamente estas asignaciones como entrada (D024): no recalcula
 * ni reconstruye la asignación.
 */
class FrozenAssignments
{
    private array $payload;
    private string $sha256;

    public function __construct(?string $path = null)
    {
        $path = $path ?? base_path('artifacts/assignments/b3_nearest_neighbor_vial.json');

        if (!is_file($path)) {
            throw new RuntimeException("Artefacto de asignaciones congeladas no encontrado: {$path}");
        }

        $hashFile = $path . '.sha256';
        if (!is_file($hashFile)) {
            throw new RuntimeException("Sidecar de hash ausente: {$hashFile}");
        }

        $registered = trim(explode(' ', (string) file_get_contents($hashFile))[0]);
        $actual = hash_file('sha256', $path);
        if (!hash_equals($registered, $actual)) {
            throw new RuntimeException("Integridad del artefacto de asignaciones FALLA: {$actual} != {$registered}");
        }

        $payload = json_decode((string) file_get_contents($path), true);
        if (!is_array($payload) || !isset($payload['rows']) || !is_array($payload['rows'])) {
            throw new RuntimeException("Artefacto de asignaciones inválido: {$path}");
        }

        $this->payload = $payload;
        $this->sha256 = $actual;
    }

    public function sha256(): string
    {
        return $this->sha256;
    }

    public function rowsSha256(): ?string
    {
        return $this->payload['integrity']['rows_sha256'] ?? null;
    }

    /**
     * @return array<int, array{mean_m: float, median_m: float, max_m: float, p95_m: float, projected_ratio: float}|null>
     */
    public function projection(int $seed): array
    {
        foreach ($this->payload['rows'] as $row) {
            if ((int) $row['instance_seed'] === $seed) {
                return $row['metrics']['M-12'] ?? [];
            }
        }

        return [];
    }

    /**
     * @return array<int, array<string, mixed>> filas indexadas por seed
     */
    public function rowsBySeed(): array
    {
        $rows = [];
        foreach ($this->payload['rows'] as $row) {
            $rows[(int) $row['instance_seed']] = $row;
        }
        ksort($rows);

        $expected = FrozenBenchmark::comparisonSeeds();
        if (array_keys($rows) !== $expected) {
            throw new RuntimeException('Las seeds del artefacto congelado no coinciden con las 10 instancias de comparación.');
        }

        return $rows;
    }

    public function source(): array
    {
        return $this->payload['source'] ?? [];
    }
}
