const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

async function request<T>(path: string, options?: RequestInit): Promise<T> {
  const res = await fetch(`${API_BASE}${path}`, {
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...options,
  });
  if (!res.ok) {
    const error = await res.text();
    throw new Error(`HTTP ${res.status}: ${error}`);
  }
  if (res.status === 204) return undefined as T;
  return res.json();
}

export interface Package {
  id: number;
  tracking_number: string;
  recipient_name: string;
  delivery_address: string;
  district: string | null;
  city: string | null;
  latitude: number;
  longitude: number;
  assigned: boolean;
  received_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    total: number;
  };
}

export interface Route {
  id: number;
  name: string;
  route_date: string;
  notes: string | null;
  route_packages_count?: number;
  total_distance_km?: number;
  avg_distance_per_delivery_km?: number;
  estimated_time?: string;
  deliveries_count?: number;
  route_packages?: RoutePackage[];
  created_at: string;
  updated_at: string;
}

export interface RoutePackage {
  id: number;
  route_id: number;
  package_id: number;
  sequence: number | null;
  assigned_at: string | null;
  package?: Package;
}

export const routesApi = {
  list: (params?: { page?: number }) => {
    const q = new URLSearchParams();
    if (params?.page) q.set('page', String(params.page));
    return request<PaginatedResponse<Route>>(`/routes?${q}`);
  },
  get: (id: number) => request<Route>(`/routes/${id}`),
  create: (data: { name: string; route_date: string; notes?: string }) =>
    request<Route>('/routes', { method: 'POST', body: JSON.stringify(data) }),
  update: (id: number, data: Partial<Route>) =>
    request<Route>(`/routes/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  delete: (id: number) => request<void>(`/routes/${id}`, { method: 'DELETE' }),
  assign: (id: number, packageId: number, sequence?: number) =>
    request<RoutePackage>(`/routes/${id}/assign`, { method: 'POST', body: JSON.stringify({ package_id: packageId, sequence }) }),
  unassign: (id: number, packageId: number) =>
    request<void>(`/routes/${id}/unassign`, { method: 'POST', body: JSON.stringify({ package_id: packageId }) }),
};

export interface Settings {
  warehouse_lat: string;
  warehouse_lng: string;
  average_speed_kmh: string;
}

export const settingsApi = {
  get: () => request<Settings>('/settings'),
  update: (data: Partial<Settings>) =>
    request<Settings>('/settings', { method: 'PUT', body: JSON.stringify(data) }),
};

export const packagesApi = {
  list: (params?: { assigned?: boolean; page?: number; per_page?: number }) => {
    const q = new URLSearchParams();
    if (params?.assigned !== undefined) q.set('assigned', String(params.assigned));
    if (params?.page) q.set('page', String(params.page));
    if (params?.per_page) q.set('per_page', String(params.per_page));
    const query = q.toString();
    return request<PaginatedResponse<Package>>(`/packages${query ? '?' + query : ''}`);
  },
  get: (id: number) => request<Package>(`/packages/${id}`),
  create: (data: Omit<Package, 'id' | 'assigned' | 'created_at' | 'updated_at'>) =>
    request<Package>('/packages', { method: 'POST', body: JSON.stringify(data) }),
  update: (id: number, data: Partial<Package>) =>
    request<Package>(`/packages/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  delete: (id: number) => request<void>(`/packages/${id}`, { method: 'DELETE' }),
};

export interface MetricsSummary {
  coverage_territorial_km: number;
  distancia_promedio_general_km: number;
  desviacion_estandar_distancias_km: number;
  balance_general_cv: number;
  balance_index: number;
  inter_cluster_min_distance_km: number;
  total_anomalias_detectadas: number;
  operational_penalty_total: number;
}

export interface RouteMetric {
  route_id: number;
  route_name: string;
  total_deliveries: number;
  min_distance_to_warehouse_km: number;
  max_distance_to_warehouse_km: number;
  avg_distance_to_warehouse_km: number;
  centroid_lat: number;
  centroid_lng: number;
  centroid_to_warehouse_km: number;
  cluster_radius_km: number;
  avg_distance_to_centroid_km: number;
  estimated_route_distance_km: number;
}

export interface Anomaly {
  delivery_id: number;
  route_id: number;
  distance_to_warehouse_km: number;
  centroid_distance_km: number;
  ratio: number;
}

export interface RankingItem {
  rank: number;
  route_id: number;
  route_name: string;
  avg_distance_km: number;
}

export interface EvaluationFiles {
  json: string;
  csv: string;
  deliveries_csv: string;
  maps: {
    overview: string | null;
    routes: string[];
    anomalies: string | null;
  };
}

export interface Parameters {
  near_delivery_threshold_km: number;
  ignored_delivery_ratio: number;
  random_seed: number | null;
  algorithm: string;
  algorithm_version: string;
  warehouse_lat: number;
  warehouse_lng: number;
  dataset: string;
  distance_mode?: 'geodesic' | 'vial';
}

export interface RouteLeg {
  route_id: number;
  from_delivery_id: number | null;
  to_delivery_id: number | null;
  from_lat: number;
  from_lng: number;
  to_lat: number;
  to_lng: number;
  distance_km: number;
  duration_min: number | null;
  geometry: [number, number][] | null;
  mode: 'geodesic' | 'vial';
}

export interface DeliveryDetails {
  id: number;
  tracking_number: string;
  recipient_name: string;
  delivery_address: string;
  district: string | null;
  city: string | null;
}

export type DeliveriesMap = Record<number, DeliveryDetails>;

export interface RouteStop {
  sequenceOrder: number;
  deliveryId: number | null;
  position: [number, number];
  distanceFromStart: number;
  distanceToNext: number;
  durationToNext: number | null;
  delivery: DeliveryDetails | null;
}

export type RouteMode = 'geodesic' | 'vial';

export interface RouteSequenceData {
  routeId: number;
  routeName: string;
  color: string;
  mode: RouteMode;
  stops: RouteStop[];
  deliveryStops: RouteStop[];
  startPoint: [number, number];
  endPoint: [number, number];
  totalDistance: number;
  totalDuration: number;
  lastDeliveryId: number | null;
}

export type RouteSequenceMap = Record<number, RouteSequenceData>;

export interface Evaluation {
  id: number;
  executed_at: string;
  total_deliveries: number;
  total_routes: number;
  metrics_summary: MetricsSummary;
  output_path?: string;
  parameters?: Parameters;
  route_metrics?: RouteMetric[];
  anomalies?: Anomaly[];
  ranking?: RankingItem[];
  route_legs?: RouteLeg[];
  deliveries?: DeliveriesMap;
  mode?: RouteMode;
  files?: EvaluationFiles;
  experiment?: {
    id: number;
    identifier: string;
    name: string;
  };
}

const API_BASE_FILES = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

export const evaluationsApi = {
  list: () => request<{ data: Evaluation[] }>('/evaluations'),
  get: (id: number) => request<Evaluation>(`/evaluations/${id}`),
  run: (params?: {
    near_delivery_threshold_km?: number;
    ignored_delivery_ratio?: number;
    random_seed?: number | null;
    algorithm?: string;
    algorithm_version?: string;
  }) => request<Evaluation>('/evaluations', { method: 'POST', body: JSON.stringify(params || {}) }),
  fileUrl: (evaluationId: number, filename: string) =>
    `${API_BASE_FILES}/evaluations/${evaluationId}/files/${filename}`,
  pdfUrl: (evaluationId: number) =>
    `${API_BASE_FILES}/evaluations/${evaluationId}/pdf`,
};

export interface Experiment {
  id: number;
  identifier: string;
  name: string;
  description: string | null;
  objective: string;
  hypothesis: string | null;
  baseline_evaluation_id: number | null;
  evaluation_ids: number[];
  author: string | null;
  created_at: string;
  updated_at: string;
  evaluations_count: number;
  report_url: string;
  report_pdf_url: string;
  evaluations?: Evaluation[];
}

export const experimentsApi = {
  list: () => request<{ data: Experiment[] }>('/experiments'),
  get: (id: number) => request<Experiment>(`/experiments/${id}`),
  reportUrl: (id: number) => `${API_BASE_FILES}/experiments/${id}/report`,
  reportPdfUrl: (id: number) => `${API_BASE_FILES}/experiments/${id}/report.pdf`,
  assetUrl: (id: number, filename: string) => `${API_BASE_FILES}/experiments/${id}/assets/${filename}`,
};

// --- Comparison Reports (SPEC-012) ---

export interface MetricAggregate {
  mean: number;
  median: number;
  stddev: number;
}

export interface StrategyData {
  family: string;
  role?: string;
  n_instances: number;
  aggregates: Record<string, MetricAggregate>;
  by_instance: Record<string, Record<string, number>>;
}

export interface MetricEvaluation {
  role: string;
  direction: 'lower' | 'higher';
  baseline_mean: number;
  method_mean: number;
  improvement_percent: number | null;
  threshold_percent?: number;
  threshold_met?: boolean;
  consistency_fraction?: number;
  consistency_percent?: number;
  consistency_required_percent?: number;
  instances_better?: number;
  instances_total?: number;
  consistency_met?: boolean;
  qualifies?: boolean;
  non_degraded?: boolean;
  instances_not_worse?: number;
}

export interface SelectionVerdict {
  baseline: boolean;
  improved_operational_metrics: number;
  required_operational_metrics: number;
  improvements: Record<string, number | null>;
  consistency: Record<string, number>;
  consistent_across_instances: boolean;
  passes: boolean;
  qualifying_metrics?: string[];
  qualification_count?: number;
  required_qualifying_metrics?: number;
  metric_evaluation?: Record<string, MetricEvaluation>;
  guard?: {
    metric: string;
    baseline_mean: number;
    method_mean: number;
    non_degraded: boolean;
    instances_not_worse: number;
    instances_total: number;
  };
}

export interface SearchRouteDiagnostic {
  termination: string;
  passes: number;
  evaluations: number;
}

export interface SearchDiagnostics {
  applicable: boolean;
  note?: string;
  budget?: {
    max_passes?: number | null;
    max_evaluations?: number | null;
    segment_lengths?: number[] | null;
    seed?: number | null;
  };
  totals?: {
    routes: number;
    converged: number;
    max_passes: number;
    max_evaluations: number;
    evaluations_total: number;
    evaluations_max: number;
    passes_total: number;
    passes_max: number;
    evaluations_mean: number;
    passes_mean: number;
  };
  by_instance?: Record<string, Record<string, SearchRouteDiagnostic>>;
}

export interface ComparisonReportSummary {
  filename: string;
  schema: string | null;
  distance_mode: string | null;
  generated_at: string | null;
  strategies_count: number;
  strategies: string[];
}

export interface SelectionCriterion {
  threshold_percent: number;
  required_operational_metrics?: number;
  consistency_percent: number;
  baseline?: string;
  improvement_metrics?: string[];
  required_qualifying_metrics?: number;
  guard_metrics?: string[];
  informational_metrics?: string[];
  tie_break?: string[];
}

export interface SelectionSummary {
  baseline: string;
  passing_methods: string[];
  selected_method: string | null;
  tie: boolean;
  verdict: string;
  tied_methods?: string[];
  tie_break_order: string[];
}

export interface SequencingExperiment {
  spec: string;
  hito: string;
  hypothesis: string;
  question: string;
  note?: string;
}

export interface SequencingBenchmark {
  artifact: string;
  sha256: string | null;
  seeds: number[];
  mode: string;
  domain: string;
  n_instances: number;
  calibration_excluded: boolean;
}

export interface SequencingConditions {
  assignment_strategy: string;
  assignment_artifact: string;
  assignment_artifact_sha256: string;
  assignment_rows_sha256?: string | null;
  assignment_frozen: boolean;
  baseline_sequencer: string;
  metric_directions: Record<string, string>;
  metric_roles: Record<string, string>;
  fleet_size: number;
  distance_mode: string;
  sequencer_params: Record<string, Record<string, unknown>>;
  m11_definition?: string;
}

export interface SequencerMetadata {
  name: string;
  method: string;
  determinism: string;
  params: Record<string, unknown>;
}

export interface SequencingTraceability {
  assignment_artifact: string;
  assignment_artifact_sha256: string;
  assignment_rows_sha256?: string | null;
  benchmark_artifact: string;
  benchmark_sha256: string | null;
  sequencing_runs_table: string;
  runs_count: number;
  assignment_rows?: Record<string, { row_sha256: string | null; n_packages: number | null }>;
  tours_sha256?: Record<string, Record<string, string>>;
}

export interface SequencingKnowledgeDebt {
  note: string;
  [key: string]: { role?: string; evidence?: string; reason?: string } | string;
}

export interface ComparisonReport {
  filename: string;
  schema: string | null;
  generated_at: string | null;
  distance_mode: string | null;
  selection_criterion: SelectionCriterion | null;
  projection_evidence: Record<string, {
    n_packages?: number;
    mean_m?: number;
    median_m?: number;
    max_m?: number;
    p95_m?: number;
    projected_ratio?: number;
  }>;
  strategies: Record<string, StrategyData>;
  selection_verdict: Record<string, SelectionVerdict>;
  raw_url: string;
  // Extensión SPEC-011 (reportes sequencing); ausente en reportes SPEC-010.
  experiment?: SequencingExperiment;
  benchmark?: SequencingBenchmark;
  conditions?: SequencingConditions;
  sequencer_metadata?: Record<string, SequencerMetadata>;
  search_diagnostics?: Record<string, SearchDiagnostics>;
  selection_summary?: SelectionSummary;
  traceability?: SequencingTraceability;
  knowledge_debt?: SequencingKnowledgeDebt;
  run_summary?: { elapsed_seconds?: number; runs_persisted?: number } | null;
}

export const comparisonReportsApi = {
  list: () => request<{ data: ComparisonReportSummary[] }>('/experimental/reports'),
  get: (filename: string) => request<ComparisonReport>(`/experimental/reports/${filename}`),
  rawUrl: (filename: string) => `${API_BASE_FILES}/experimental/reports/${filename}/raw`,
};
