<?php

namespace Tests\Feature;

use App\Experimental\Benchmark\FrozenBenchmark;
use App\Experimental\Benchmark\Instance;
use App\Experimental\Benchmark\InstanceGenerator;
use App\Experimental\Distances\BatchRoadDistanceProvider;
use App\Experimental\Distances\RoadProjector;
use App\Services\OsrmClient;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * BUG-005: el troceo por bloques de la petición OSRM `table` dejaba los pares
 * inter-bloque en 0.0 km / duración null. Verifica que la matriz vial se
 * construya completa (todas las celdas pobladas) para instancias > 100 puntos.
 */
class RoadDistanceProviderRegressionTest extends TestCase
{
    private function fakeOsrm(array $cells): FakeOsrmClient
    {
        return new FakeOsrmClient($cells);
    }

    public function test_matrix_covers_all_cross_block_pairs(): void
    {
        Storage::fake('experimental');

        $instance = (new InstanceGenerator(new FrozenBenchmark()))->generate(101, 120, 'mixed');
        $n = count($instance->deliveries) + 1; // +1 depósito

        // OSRM simulado: proyección idéntica y tabla con distancias/duraciones
        // derivadas de las posiciones dentro del bloque pedido.
        $osrm = new FakeOsrmClient();
        $provider = new BatchRoadDistanceProvider($osrm, 'experimental');

        $matrix = $provider->build($instance);

        $this->assertSame($n, $matrix->size());

        $nullDurations = 0;
        $zeroDistances = 0;
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if ($i === $j) {
                    continue;
                }
                if ($matrix->durationMin($i, $j) === null) {
                    $nullDurations++;
                }
                if ($matrix->distanceKm($i, $j) <= 0.0) {
                    $zeroDistances++;
                }
            }
        }

        $this->assertSame(0, $nullDurations, 'No debe quedar ningún par con duración null');
        $this->assertSame(0, $zeroDistances, 'No debe quedar ningún par a distancia 0 (salvo diagonal)');

        // Un par explícitamente inter-bloque: fila 0, columna 100 (bloques 0-99 y 100+).
        $this->assertGreaterThan(0.0, $matrix->distanceKm(0, 100));
        $this->assertNotNull($matrix->durationMin(0, 100));
    }

    public function test_projection_is_identity_with_ok_routes(): void
    {
        Storage::fake('experimental');

        $instance = (new InstanceGenerator(new FrozenBenchmark()))->generate(102, 20, 'concentrated');

        $osrm = new FakeOsrmClient();
        $projector = new RoadProjector($osrm, 'experimental');
        $projection = $projector->project($instance);

        $this->assertSame(count($instance->deliveries) + 1, count($projection['points']));
        foreach ($projection['projection_distances_m'] as $d) {
            $this->assertIsInt($d);
        }
    }
}

/**
 * Cliente OSRM simulado: `/nearest` devuelve el mismo punto (proyección
 * identidad) y `/table` responde para cualquier combinación de bloques con
 * valores derivados de los índices internos de la petición.
 */
class FakeOsrmClient extends OsrmClient
{
    public function __construct()
    {
        parent::__construct('http://fake-osrm:0000');
    }

    public function nearest(float $lng, float $lat): array
    {
        return ['lat' => $lat, 'lng' => $lng, 'distance_m' => 0];
    }

    public function table(array $coordinates, ?array $sources = null, ?array $destinations = null): array
    {
        $nSrc = count($sources ?? []);
        $nDst = count($destinations ?? []);

        $distances = [];
        $durations = [];
        for ($i = 0; $i < $nSrc; $i++) {
            $distRow = [];
            $durRow = [];
            for ($k = 0; $k < $nDst; $k++) {
                $distRow[] = 1.0 + (($i + 1) * 0.01) + (($k + 1) * 0.01);
                $durRow[] = 1.0 + (($i + 1) * 0.1) + (($k + 1) * 0.1);
            }
            $distances[] = $distRow;
            $durations[] = $durRow;
        }

        return [
            'distances_km' => $distances,
            'durations_min' => $durations,
            'code' => 'Ok',
        ];
    }
}
