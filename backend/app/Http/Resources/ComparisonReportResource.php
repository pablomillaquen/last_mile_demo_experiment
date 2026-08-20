<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComparisonReportResource extends JsonResource
{
    protected string $filename;

    public function __construct(array $resource, string $filename)
    {
        parent::__construct($resource);
        $this->filename = $filename;
    }

    public function toArray(Request $request): array
    {
        $data = $this->resource;

        return [
            'filename' => $this->filename,
            'schema' => $data['schema'] ?? null,
            'generated_at' => $data['generated_at'] ?? null,
            'distance_mode' => $data['distance_mode'] ?? null,
            'selection_criterion' => $data['selection_criterion'] ?? null,
            'projection_evidence' => $data['projection_evidence'] ?? [],
            'strategies' => $this->formatStrategies($data['strategies'] ?? []),
            'selection_verdict' => $this->formatVerdict($data['selection_verdict'] ?? []),
            'raw_url' => url("/api/experimental/reports/{$this->filename}/raw"),
        ];
    }

    private function formatStrategies(array $strategies): array
    {
        $formatted = [];
        foreach ($strategies as $name => $strategy) {
            $formatted[$name] = [
                'family' => $strategy['family'] ?? 'unknown',
                'n_instances' => $strategy['n_instances'] ?? 0,
                'aggregates' => $strategy['aggregates'] ?? [],
                'by_instance' => $strategy['by_instance'] ?? [],
            ];
        }
        return $formatted;
    }

    private function formatVerdict(array $verdict): array
    {
        $formatted = [];
        foreach ($verdict as $name => $v) {
            $formatted[$name] = [
                'baseline' => $v['baseline'] ?? false,
                'improved_operational_metrics' => $v['improved_operational_metrics'] ?? 0,
                'required_operational_metrics' => $v['required_operational_metrics'] ?? 0,
                'improvements' => $v['improvements'] ?? [],
                'consistency' => $v['consistency'] ?? [],
                'consistent_across_instances' => $v['consistent_across_instances'] ?? false,
                'passes' => $v['passes'] ?? false,
            ];
        }
        return $formatted;
    }
}
