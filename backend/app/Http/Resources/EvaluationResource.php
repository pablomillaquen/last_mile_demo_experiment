<?php

namespace App\Http\Resources;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'executed_at' => $this->executed_at->toIso8601String(),
            'total_deliveries' => $this->total_deliveries,
            'total_routes' => $this->total_routes,
            'metrics_summary' => $this->metrics_summary,
        ];

        if ($this->relationLoaded('detailedMetrics')) {
            $detailed = $this->detailedMetrics;
            $data['route_metrics'] = $detailed['route_metrics'] ?? [];
            $data['anomalies']     = $detailed['anomalies']  ?? [];
            $data['ranking']       = $detailed['ranking']    ?? [];
            $data['route_legs']    = $detailed['route_legs'] ?? [];
            $raw = $detailed['files'] ?? null;
            $data['files'] = is_array($raw) && !empty($raw) ? $raw : null;

            $data['deliveries'] = self::resolveDeliveries($detailed['route_legs'] ?? []);
        }

        if ($this->output_path !== null) {
            $data['output_path'] = $this->output_path;
        }

        if ($this->parameters !== null) {
            $data['parameters'] = $this->parameters;
        }

        return $data;
    }

    public static function resolveDeliveries(array $routeLegs): array
    {
        $deliveryIds = collect($routeLegs)
            ->flatMap(fn($leg) => array_filter([$leg['from_delivery_id'] ?? null, $leg['to_delivery_id'] ?? null]))
            ->filter()
            ->unique()
            ->values();

        if ($deliveryIds->isEmpty()) {
            return [];
        }

        return Package::whereIn('id', $deliveryIds)
            ->get()
            ->mapWithKeys(fn($pkg) => [$pkg->id => [
                'id' => $pkg->id,
                'tracking_number' => $pkg->tracking_number,
                'recipient_name' => $pkg->recipient_name,
                'delivery_address' => $pkg->delivery_address,
                'district' => $pkg->district,
                'city' => $pkg->city,
            ]])
            ->toArray();
    }
}
