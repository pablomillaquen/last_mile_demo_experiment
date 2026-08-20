<?php

namespace App\Http\Controllers;

use App\Http\Resources\ComparisonReportResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ExperimentalReportController extends Controller
{
    private const ALLOWED_EXTENSION = 'json';

    public function index(): JsonResponse
    {
        $disk = Storage::disk('experimental');
        $files = $disk->files('reports');

        $reports = [];
        foreach ($files as $path) {
            $filename = basename($path);
            if (pathinfo($filename, PATHINFO_EXTENSION) !== self::ALLOWED_EXTENSION) {
                continue;
            }

            $raw = $disk->get($path);
            $data = json_decode($raw, true);
            if (!is_array($data)) {
                continue;
            }

            $reports[] = [
                'filename' => $filename,
                'schema' => $data['schema'] ?? null,
                'distance_mode' => $data['distance_mode'] ?? null,
                'generated_at' => $data['generated_at'] ?? null,
                'strategies_count' => count($data['strategies'] ?? []),
                'strategies' => array_keys($data['strategies'] ?? []),
            ];
        }

        usort($reports, fn($a, $b) => strcmp($b['filename'], $a['filename']));

        return response()->json(['data' => $reports]);
    }

    public function show(string $filename): JsonResponse
    {
        $report = $this->loadReport($filename);

        return response()->json(
            (new ComparisonReportResource($report, $filename))->toArray(request())
        );
    }

    public function raw(string $filename)
    {
        $this->validateFilename($filename);

        $disk = Storage::disk('experimental');
        $path = "reports/{$filename}";

        if (!$disk->exists($path)) {
            abort(404, 'Report not found');
        }

        return response($disk->get($path), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    private function loadReport(string $filename): array
    {
        $this->validateFilename($filename);

        $disk = Storage::disk('experimental');
        $path = "reports/{$filename}";

        if (!$disk->exists($path)) {
            abort(404, 'Report not found');
        }

        $raw = $disk->get($path);
        $data = json_decode($raw, true);

        if (!is_array($data)) {
            abort(500, 'Invalid report format');
        }

        return $data;
    }

    private function validateFilename(string $filename): void
    {
        if (str_contains($filename, '..') || str_contains($filename, '/')) {
            abort(400, 'Invalid filename');
        }

        if (pathinfo($filename, PATHINFO_EXTENSION) !== self::ALLOWED_EXTENSION) {
            abort(400, 'Invalid file extension');
        }
    }
}
