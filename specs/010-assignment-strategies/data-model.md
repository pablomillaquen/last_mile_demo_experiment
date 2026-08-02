# Data Model — SPEC-010: Evaluación experimental de estrategias de asignación automática

## 1. Estructuras nuevas (experimental pipeline)

### Assignment

Resultado de una estrategia: qué paquetes van en cada ruta.

```typescript
interface Assignment {
  instance_seed: number;
  strategy: string;            // 'kmeans' | 'sweep' | ...
  family: 'partitioning' | 'route_building' | 'baseline';
  params: Record<string, any>; // calibración de la estrategia
  routes: Record<route_id, delivery_id[]>;  // route → paquetes
  created_at: string;
}
```

### AssignmentRun (persistida)

Corrida estrategia × instancia con metadata completa para trazabilidad (RF-5, HU-6).

```typescript
interface AssignmentRun {
  id: number;
  strategy: string;
  family: 'partitioning' | 'route_building' | 'baseline';
  params: Record<string, any>;
  instance_seed: number;
  n_packages: number;
  distance_mode: 'vial' | 'geodesic_penalized';
  app_version: string;         // reemplaza metadata 'algorithm' => 'unknown'
  metrics: Record<M1..M11, number>;
  created_at: string;
}
```

### BenchmarkInstance (persistida)

Instancia determinista del benchmark (RF-3).

```typescript
interface BenchmarkInstance {
  id: number;
  seed: number;
  n_packages: number;
  distribution: 'concentrated' | 'dispersed' | 'mixed';
  domain: 'valparaiso';
  deliveries: { id: number; lat: number; lng: number }[];
  depot: { lat: number; lng: number };
}
```

## 2. Reutilización (no se reimplementa)

- **M1–M6**: salen de `MetricsCalculatorService` (SPEC-003): `cluster_radius_km`,
  `inter_cluster_min_distance_km`, `balance_index`, `distance_to_centroid`,
  `distance_to_warehouse`, penalización RF-17.
- **Distancias viales**: `DistanceService` (SPEC-006/007) extendido con batch `table` + caché.
- **Evaluaciones históricas**: no se modifican (RNF-7). El pipeline experimental escribe en
  estructuras nuevas.

## 3. Secuenciador neutro

Orden fijo aplicado a toda asignación antes de computar métricas de recorrido (RF-4, S1):
nearest-neighbor desde el depósito. Idéntico para todas las estrategias para aislar el efecto
de la asignación (D018).
