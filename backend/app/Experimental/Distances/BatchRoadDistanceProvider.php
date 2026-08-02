<?php

namespace App\Experimental\Distances;

use App\Experimental\Benchmark\Instance;
use App\Services\OsrmClient;
use Illuminate\Support\Facades\Storage;

/**
 * RF-7: matriz de distancias viales vía OSRM `table` (batch), con caché en disco
 * claveada por hash de coordenadas y fallback geodésico por pares no resueltos
 * (NoRoute/NoSegment/ConnectionError). El fallback geodésico queda marcado con
 * duración null y distancia haversine (esquema penalizado implícito: menos
 * información para el secuenciador y las métricas M-6/M-7).
 *
 * D023: las coordenadas de la matriz vial provienen de la proyección vial única
 * (RoadProjector, `/nearest`), no de las coordenadas originales del benchmark,
 * eliminando el snapping implícito no determinista de OSRM.
 */
class BatchRoadDistanceProvider implements DistanceProvider
{
    public function __construct(
        private OsrmClient $osrm,
        private ?string $cacheDisk = 'experimental'
    ) {}

    public function build(Instance $instance): DistanceMatrix
    {
        $projection = (new RoadProjector($this->osrm, $this->cacheDisk))->project($instance);
        $points = $projection['points'];

        $coordinates = array_map(fn($p) => [$p['lng'], $p['lat']], $points);
        $cacheKey = $this->cacheKey($coordinates);
        $cached = $this->readCache($cacheKey);

        if ($cached !== null) {
            return new DistanceMatrix($points, $cached['distances'], $cached['durations'], 'vial', $projection['stats']);
        }

        [$distances, $durations] = $this->fetchWithFallback($points, $coordinates);

        $this->writeCache($cacheKey, $distances, $durations);

        return new DistanceMatrix($points, $distances, $durations, 'vial', $projection['stats']);
    }

    /**
     * @param array<array{id:int,lat:float,lng:float}> $points
     * @param array<array{float,float}>                $coordinates [lng, lat]
     * @return array{0:array<array<float>>, 1:array<array<float|null>>}
     */
    private function fetchWithFallback(array $points, array $coordinates): array
    {
        $n = count($points);
        $distances = array_fill(0, $n, array_fill(0, $n, 0.0));
        $durations = array_fill(0, $n, array_fill(0, $n, null));

        // OSRM table limita el número de coordenadas por petición; se trocea la
        // matriz completa en bloques sources×destinations para cubrir TODAS las
        // celdas (BUG-005: antes solo se pedían los bloques diagonales, dejando
        // en 0.0 los pares inter-bloque y corrompiendo las métricas viales).
        $block = 100;
        for ($si = 0; $si < $n; $si += $block) {
            $sei = min($n, $si + $block);
            for ($dj = 0; $dj < $n; $dj += $block) {
                $dej = min($n, $dj + $block);
                $blockCoords = array_merge(
                    array_slice($coordinates, $si, $sei - $si),
                    array_slice($coordinates, $dj, $dej - $dj)
                );
                $sources = range(0, ($sei - $si) - 1);
                $destinations = range($sei - $si, ($sei - $si) + ($dej - $dj) - 1);
                $result = $this->osrm->table($blockCoords, $sources, $destinations);

                foreach ($result['distances_km'] as $i => $row) {
                    $gi = $si + $i;
                    foreach ($row as $k => $v) {
                        $gj = $dj + $k;
                        if ($v === null) {
                            $distances[$gi][$gj] = DistanceMatrix::haversine(
                                $points[$gi]['lat'], $points[$gi]['lng'],
                                $points[$gj]['lat'], $points[$gj]['lng']
                            );
                        } else {
                            $distances[$gi][$gj] = $v;
                            $durations[$gi][$gj] = $result['durations_min'][$i][$k] ?? null;
                        }
                    }
                }
            }
        }

        return [$distances, $durations];
    }

    private function cacheKey(array $coordinates): string
    {
        return hash('sha256', json_encode($coordinates));
    }

    /**
     * @return array{distances: array<array<float>>, durations: array<array<float|null>>}|null
     */
    private function readCache(string $key): ?array
    {
        $disk = Storage::disk($this->cacheDisk);
        if (!$disk->exists("matrix/$key.json")) {
            return null;
        }

        try {
            $data = json_decode($disk->get("matrix/$key.json"), true);
            if (!isset($data['distances'], $data['durations'])) {
                return null;
            }

            return [
                'distances' => $data['distances'],
                'durations' => $data['durations'],
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<array<float>>           $distances
     * @param array<array<float|null>>      $durations
     */
    private function writeCache(string $key, array $distances, array $durations): void
    {
        try {
            Storage::disk($this->cacheDisk)->put(
                "matrix/$key.json",
                json_encode(['distances' => $distances, 'durations' => $durations], JSON_PRETTY_PRINT)
            );
        } catch (\Throwable) {
            // El caché es best-effort: una falla no debe romper la corrida.
        }
    }
}
