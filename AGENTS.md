<!-- SPECKIT START -->
Active spec: specs/010-assignment-strategies/ (SPEC-010 — Draft)
Completed specs: specs/003-results-measurement/ (SPEC-003), specs/004-experiment-reporting/ (SPEC-004), specs/005-research-publication/ (SPEC-005), specs/006-road-network-integration/ (SPEC-006), specs/007-road-network-visualization/ (SPEC-007), specs/008-visual-analytics-comparacion/ (SPEC-008), specs/009-route-sequence-interpretation/ (SPEC-009)
Experiments: experiments/001-baseline-comparison/ (baseline analysis), experiments/002-road-network/ (geodesic vs vial)
Research: research/ (hallazgos, preguntas, decisiones, contribuciones, evidence-matrix)
Current state: SPEC-010 activa (draft): framework experimental de evaluacion de estrategias de asignacion automatica (harness AssignmentStrategy + benchmark congelado: 10 instancias de comparacion + 3 de calibracion, Valparaiso, flota 4, capacidad=paquetes + 7 estrategias: 2 baselines + familia A particionado [KMeans, Balanced KMeans] + familia B construccion de rutas [Sweep, Clarke-Wright, Nearest Neighbor] + diseno experimental VI/DV/controladas + calibracion comun pre-registrada + criterio de seleccion por estrategia + HYP-010-01). SPEC-009 implementada (cierre pendiente: checklist H8, H018). 20 hallazgos (H001-H020), 19 preguntas (PI-001-PI-019; PI-020 pendiente en preguntas-investigacion), 24 decisiones (D001-D024), 5 contribuciones (C001-C005), 6 validaciones (V001-V006), 9 bugs cerrados (BUG-001-BUG-009). D020: tres baselines (operacional/tecnico/control). D021: dominio Valparaiso + SPEC-010 unica (sin fragmentar). D022: definicion matematica de M-10 (compacidad) se fija en H4; termino "centroide vial" prohibido. D023: normalizacion vial via /nearest (proyeccion unica previa). D024: los artefactos experimentales congelados (benchmark, baselines) nunca dependen exclusivamente de la BD mutable; se preservan como artefacto versionado + SHA-256 (baseline:export/verify/restore) y los tests jamás tocan la BD principal (phpunit force="true" + <server> + guard sqlite en TestCase). BUG-008: evaluaciones historicas incompletas (output_path apuntaba a storage inexistente; fallback determinista de route_legs desde deliveries_flat + fix SSR leaflet). BUG-009: modo vial ausente en mapas (reconstructVialRouteLegs con OSRM + cache experimental/evaluation_legs/eval_{id}_vial.json; evals 8-13). PI-019: mejores estrategias de asignacion — abierta (SPEC-010). Resultado vial valido: ninguna estrategia pasa CA-12 (H020, H0 documentada). Benchmark congelado preservado en backend/artifacts/benchmark/benchmark.json (+ .sha256).

Stack: Laravel 12 (PHP 8.2) + NextJS 14 (TypeScript) + PostgreSQL 16 + Leaflet + OpenStreetMap + OSRM
Orquestacion: Docker Compose

Principios activos: Evidencia Antes de Solucion, Decisiones Medibles,
Complejidad Incremental, Docker First
Active plan: specs/010-assignment-strategies/plan.md (H0–H8, 40 tareas en 10 fases)
Conventions:
- experiments/<num>-<name>/ para analisis exploratorios y comparaciones
- specs/<num>-<name>/ para especificaciones formales
- research/ para conocimiento acumulativo (hallazgos, preguntas, decisiones, contribuciones)
<!-- SPECKIT END -->
