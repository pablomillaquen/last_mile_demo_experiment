<?php

namespace App\Http\Controllers;

use App\Exports\MetricsExporter;
use App\Http\Resources\EvaluationResource;
use App\Models\Evaluation;
use App\Models\Experiment;
use App\Services\MeasurementService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvaluationController extends Controller
{
    private MeasurementService $measurementService;
    private MetricsExporter $metricsExporter;

    public function __construct(MeasurementService $measurementService, MetricsExporter $metricsExporter)
    {
        $this->measurementService = $measurementService;
        $this->metricsExporter = $metricsExporter;
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'near_delivery_threshold_km' => 'sometimes|numeric|min:0.001',
            'ignored_delivery_ratio' => 'sometimes|numeric|min:1.0001',
            'random_seed' => 'sometimes|integer|nullable',
            'algorithm' => 'sometimes|string|max:100',
            'algorithm_version' => 'sometimes|string|max:20',
            'distance_mode' => 'sometimes|in:geodesic,vial',
        ]);

        $parameters = array_merge([
            'near_delivery_threshold_km' => 1.0,
            'ignored_delivery_ratio' => 2.0,
            'random_seed' => null,
            'algorithm' => 'unknown',
            'algorithm_version' => '1.0',
            'distance_mode' => config('evaluation.distance_mode'),
        ], $validated);

        $warehouse = $this->measurementService->loadWarehouse();
        $parameters['warehouse_lat'] = $warehouse['lat'];
        $parameters['warehouse_lng'] = $warehouse['lng'];
        $parameters['dataset'] = 'Valparaíso Demo';

        $timestamp = Carbon::now()->format('Ymd_His') . '_' . \Illuminate\Support\Str::random(6);
        $outputDir = 'evaluations/' . $timestamp;
        $outputPath = Storage::disk('local')->path($outputDir);

        $result = $this->measurementService->execute($parameters, $outputPath);

        $files = [];

        $result['files'] = [
            'json' => $outputDir . '/evaluation.json',
            'csv' => $outputDir . '/evaluation.csv',
            'deliveries_csv' => $outputDir . '/deliveries.csv',
        ];

        $mapFiles = $result['map_files'] ?? [];
        $result['files']['maps'] = [
            'overview' => !empty($mapFiles['overview']) ? $outputDir . '/' . $mapFiles['overview'] : null,
            'routes' => array_map(fn($f) => $outputDir . '/' . $f, $mapFiles['routes'] ?? []),
            'anomalies' => !empty($mapFiles['anomalies']) ? $outputDir . '/' . $mapFiles['anomalies'] : null,
        ];

        $jsonPath = $outputPath . '/evaluation.json';
        $this->metricsExporter->exportJson($result, $jsonPath);
        $files['json'] = $outputDir . '/evaluation.json';

        $csvPath = $outputPath . '/evaluation.csv';
        $this->metricsExporter->exportCsv($result['route_metrics'], $csvPath);
        $files['csv'] = $outputDir . '/evaluation.csv';

        $deliveriesFlat = $result['deliveries_flat'] ?? [];
        $deliveriesPath = $outputPath . '/deliveries.csv';
        $this->metricsExporter->exportDeliveriesCsv($deliveriesFlat, $deliveriesPath);
        $files['deliveries_csv'] = $outputDir . '/deliveries.csv';

        $result['metrics_summary']['execution_time_sec'] = $result['execution_time_sec'] ?? 0;
        $result['metrics_summary']['mode'] = $parameters['distance_mode'];
        $metricsSummary = $result['metrics_summary'];

        $evaluation = Evaluation::create([
            'executed_at' => Carbon::now(),
            'parameters' => $parameters,
            'total_deliveries' => $result['total_deliveries'],
            'total_routes' => $result['total_routes'],
            'metrics_summary' => $metricsSummary,
            'output_path' => $outputDir,
        ]);

        $response = array_merge(
            (new EvaluationResource($evaluation))->toArray($request),
            [
                'mode' => $parameters['distance_mode'],
                'execution_time_sec' => $result['execution_time_sec'],
                'route_metrics' => $result['route_metrics'],
                'anomalies' => $result['anomalies'],
                'ranking' => $result['ranking'],
                'route_legs' => $result['route_legs'],
                'files' => $files,
                'deliveries' => EvaluationResource::resolveDeliveries($result['route_legs'] ?? []),
            ]
        );

        return response()->json($response, 201);
    }

    public function index(): JsonResponse
    {
        $evaluations = Evaluation::orderBy('executed_at', 'desc')
            ->get(['id', 'executed_at', 'total_deliveries', 'total_routes', 'metrics_summary']);

        return response()->json([
            'data' => EvaluationResource::collection($evaluations),
        ]);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $evaluation = Evaluation::findOrFail($id);

        $outputPath = Storage::disk('local')->path($evaluation->output_path);
        $jsonFile = $outputPath . '/evaluation.json';

        $detailed = [];
        if (file_exists($jsonFile)) {
            $detailed = json_decode(file_get_contents($jsonFile), true) ?? [];
        }

        if (empty($detailed['route_legs']) && !empty($detailed['deliveries_flat'])) {
            $warehouse = [
                'lat' => (float) ($detailed['parameters']['warehouse_lat'] ?? -33.045),
                'lng' => (float) ($detailed['parameters']['warehouse_lng'] ?? -71.62),
            ];
            $isVial = ($detailed['parameters']['distance_mode'] ?? 'geodesic') === 'vial';
            $detailed['route_legs'] = $isVial
                ? $this->reconstructVialRouteLegs($detailed['deliveries_flat'], $warehouse, (int) $evaluation->id)
                : $this->reconstructRouteLegs($detailed['deliveries_flat'], $warehouse);
        }

        if (empty($detailed['files']) && !empty($detailed['map_files'])) {
            $outputDir = 'evaluations/' . basename($evaluation->output_path);
            $mapFiles = $detailed['map_files'];
            $detailed['files'] = [
                'json' => $outputDir . '/evaluation.json',
                'csv' => $outputDir . '/evaluation.csv',
                'deliveries_csv' => $outputDir . '/deliveries.csv',
                'maps' => [
                    'overview' => !empty($mapFiles['overview']) ? $outputDir . '/' . $mapFiles['overview'] : null,
                    'routes' => array_map(fn($f) => $outputDir . '/' . $f, $mapFiles['routes'] ?? []),
                    'anomalies' => !empty($mapFiles['anomalies']) ? $outputDir . '/' . $mapFiles['anomalies'] : null,
                ],
            ];
        }

        $evaluation->setRelation('detailedMetrics', $detailed);

        $experiment = Experiment::whereJsonContains('evaluation_ids', $id)->first(['id', 'identifier', 'name']);

        $response = (new EvaluationResource($evaluation))->toArray($request);
        if ($experiment) {
            $response['experiment'] = $experiment->toArray();
        }

        return response()->json($response);
    }

    public function file(int $id, string $filename)
    {
        $evaluation = Evaluation::findOrFail($id);

        $allowedExtensions = ['json', 'csv', 'png'];
        $sanitized = basename($filename);

        $ext = strtolower(pathinfo($sanitized, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            abort(404);
        }

        $filePath = Storage::disk('local')->path($evaluation->output_path . '/' . $sanitized);
        if (!file_exists($filePath)) {
            abort(404);
        }

        $mimeTypes = [
            'json' => 'application/json',
            'csv' => 'text/csv',
            'png' => 'image/png',
        ];

        return response()->file($filePath, [
            'Content-Type' => $mimeTypes[$ext] ?? 'application/octet-stream',
        ]);
    }

    public function pdf(int $id)
    {
        $evaluation = Evaluation::findOrFail($id);

        $pdfPath = app(\App\Services\PdfReportService::class)->generate($id);

        return response()->file($pdfPath, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function reconstructRouteLegs(array $deliveriesFlat, array $warehouse): array
    {
        $legs = [];
        $grouped = [];

        foreach ($deliveriesFlat as $delivery) {
            $grouped[$delivery['route_id']][] = $delivery;
        }

        foreach ($grouped as $routeId => $deliveries) {
            if (empty($deliveries)) {
                continue;
            }

            $prevLat = $warehouse['lat'];
            $prevLng = $warehouse['lng'];
            $prevDeliveryId = null;

            foreach ($deliveries as $delivery) {
                $distance = \App\Services\HaversineService::calculate(
                    $prevLat, $prevLng, (float) $delivery['latitude'], (float) $delivery['longitude']
                );

                $legs[] = [
                    'route_id' => (int) $routeId,
                    'from_delivery_id' => $prevDeliveryId,
                    'to_delivery_id' => (int) $delivery['delivery_id'],
                    'from_lat' => $prevLat,
                    'from_lng' => $prevLng,
                    'to_lat' => (float) $delivery['latitude'],
                    'to_lng' => (float) $delivery['longitude'],
                    'distance_km' => round($distance, 4),
                    'duration_min' => null,
                    'geometry' => null,
                    'mode' => 'geodesic',
                ];

                $prevLat = (float) $delivery['latitude'];
                $prevLng = (float) $delivery['longitude'];
                $prevDeliveryId = (int) $delivery['delivery_id'];
            }

            $returnDistance = \App\Services\HaversineService::calculate(
                $prevLat, $prevLng, $warehouse['lat'], $warehouse['lng']
            );

            $legs[] = [
                'route_id' => (int) $routeId,
                'from_delivery_id' => $prevDeliveryId,
                'to_delivery_id' => null,
                'from_lat' => $prevLat,
                'from_lng' => $prevLng,
                'to_lat' => $warehouse['lat'],
                'to_lng' => $warehouse['lng'],
                'distance_km' => round($returnDistance, 4),
                'duration_min' => null,
                'geometry' => null,
                'mode' => 'geodesic',
            ];
        }

        return $legs;
    }

    private function reconstructVialRouteLegs(array $deliveriesFlat, array $warehouse, int $evaluationId): array
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('experimental');
        $cachePath = "evaluation_legs/eval_{$evaluationId}_vial.json";

        if ($disk->exists($cachePath)) {
            try {
                $cached = json_decode($disk->get($cachePath), true);
                if (is_array($cached)) {
                    return $cached;
                }
            } catch (\Throwable) {
                // best-effort: regenerar si el cache está corrupto
            }
        }

        $distanceService = app(\App\Services\DistanceService::class);
        $distanceService->setMode('vial');

        $legs = [];
        $grouped = [];

        foreach ($deliveriesFlat as $delivery) {
            $grouped[$delivery['route_id']][] = $delivery;
        }

        foreach ($grouped as $routeId => $deliveries) {
            if (empty($deliveries)) {
                continue;
            }

            $prevLat = $warehouse['lat'];
            $prevLng = $warehouse['lng'];
            $prevDeliveryId = null;

            foreach ($deliveries as $delivery) {
                $result = $distanceService->calculate(
                    $prevLat, $prevLng, (float) $delivery['latitude'], (float) $delivery['longitude']
                );

                $legs[] = [
                    'route_id' => (int) $routeId,
                    'from_delivery_id' => $prevDeliveryId,
                    'to_delivery_id' => (int) $delivery['delivery_id'],
                    'from_lat' => $prevLat,
                    'from_lng' => $prevLng,
                    'to_lat' => (float) $delivery['latitude'],
                    'to_lng' => (float) $delivery['longitude'],
                    'distance_km' => round($result['distance_km'], 4),
                    'duration_min' => $result['duration_min'],
                    'geometry' => $result['geometry'],
                    'mode' => $result['mode'],
                ];

                $prevLat = (float) $delivery['latitude'];
                $prevLng = (float) $delivery['longitude'];
                $prevDeliveryId = (int) $delivery['delivery_id'];
            }

            $returnResult = $distanceService->calculate(
                $prevLat, $prevLng, $warehouse['lat'], $warehouse['lng']
            );

            $legs[] = [
                'route_id' => (int) $routeId,
                'from_delivery_id' => $prevDeliveryId,
                'to_delivery_id' => null,
                'from_lat' => $prevLat,
                'from_lng' => $prevLng,
                'to_lat' => $warehouse['lat'],
                'to_lng' => $warehouse['lng'],
                'distance_km' => round($returnResult['distance_km'], 4),
                'duration_min' => $returnResult['duration_min'],
                'geometry' => $returnResult['geometry'],
                'mode' => $returnResult['mode'],
            ];
        }

        try {
            $disk->put($cachePath, json_encode($legs));
        } catch (\Throwable) {
            // best-effort: el cache es un acelerador, no un requisito
        }

        return $legs;
    }

}
