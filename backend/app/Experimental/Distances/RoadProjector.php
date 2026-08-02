<?php

namespace App\Experimental\Distances;

use App\Experimental\Benchmark\Instance;
use App\Services\OsrmClient;
use Illuminate\Support\Facades\Storage;

/**
 * D023: proyección vial única de los puntos de entrega de una instancia.
 *
 * Antes de calcular cualquier matriz vial, cada punto del benchmark se proyecta
 * una única vez sobre la red vial mediante `/nearest`. Las coordenadas originales
 * permanecen inalteradas; las coordenadas proyectadas existen únicamente para las
 * mediciones viales. El artefacto se persiste (road_projection.json) y es
 * independiente de estrategia, corrida y orden.
 */
class RoadProjector
{
    public function __construct(
        private OsrmClient $osrm,
        private ?string $cacheDisk = 'experimental'
    ) {}

    /**
     * Proyecta todos los puntos de la instancia (depósito + entregas).
     *
     * @return array{
     *   points: array<int, array{id:int, lat:float, lng:float}>,
     *   projection_distances_m: array<int, float|null>,
     *   stats: array{mean_m: float, median_m: float, max_m: float, p95_m: float, projected_ratio: float}
     * }
     */
    public function project(Instance $instance): array
    {
        $points = [['id' => 0, 'lat' => $instance->depot['lat'], 'lng' => $instance->depot['lng']]];
        foreach ($instance->deliveries as $d) {
            $points[] = ['id' => $d['id'], 'lat' => $d['lat'], 'lng' => $d['lng']];
        }

        $coordinates = array_map(fn($p) => [$p['lng'], $p['lat']], $points);
        $cacheKey = hash('sha256', json_encode($coordinates));
        $cached = $this->readCache($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $projected = [];
        $projectionDistances = [];
        foreach ($points as $p) {
            $n = $this->osrm->nearest($p['lng'], $p['lat']);
            $projected[] = ['id' => $p['id'], 'lat' => $n['lat'], 'lng' => $n['lng']];
            $projectionDistances[] = $n['distance_m'];
        }

        $result = [
            'points' => $projected,
            'projection_distances_m' => $projectionDistances,
            'stats' => $this->stats($projectionDistances),
        ];

        $this->writeCache($cacheKey, $result);

        return $result;
    }

    /**
     * @param array<int, float|null> $distances en metros
     * @return array{mean_m: float, median_m: float, max_m: float, p95_m: float, projected_ratio: float}
     */
    private function stats(array $distances): array
    {
        $known = array_values(array_filter($distances, fn($v) => $v !== null));
        $n = count($known);

        if ($n === 0) {
            return ['mean_m' => 0.0, 'median_m' => 0.0, 'max_m' => 0.0, 'p95_m' => 0.0, 'projected_ratio' => 0.0];
        }

        sort($known);
        $mean = array_sum($known) / $n;
        $median = $n % 2 === 0
            ? ($known[$n / 2 - 1] + $known[$n / 2]) / 2
            : $known[(int) floor($n / 2)];
        $p95 = $known[(int) min($n - 1, ceil(0.95 * $n) - 1)];

        return [
            'mean_m' => round($mean, 1),
            'median_m' => round($median, 1),
            'max_m' => round($known[$n - 1], 1),
            'p95_m' => round($p95, 1),
            'projected_ratio' => round($n / count($distances), 4),
        ];
    }

    private function readCache(string $key): ?array
    {
        $disk = Storage::disk($this->cacheDisk);
        if (!$disk->exists("projections/$key.json")) {
            return null;
        }

        try {
            $data = json_decode($disk->get("projections/$key.json"), true);
            if (!isset($data['points'], $data['projection_distances_m'], $data['stats'])) {
                return null;
            }

            return $data;
        } catch (\Throwable) {
            return null;
        }
    }

    private function writeCache(string $key, array $result): void
    {
        try {
            Storage::disk($this->cacheDisk)->put(
                "projections/$key.json",
                json_encode($result, JSON_PRETTY_PRINT)
            );
        } catch (\Throwable) {
            // El caché es best-effort: una falla no debe romper la corrida.
        }
    }
}
