# SPEC-012 — Observabilidad Experimental · Tasks

**Prerrequisitos**: plan.md, spec.md, D028 registrada, disco `experimental` configurado.

## H0 — Infraestructura backend

| Tarea | Descripción | CA |
|---|---|---|
| T001 | Crear `ExperimentalReportController.php` con métodos `index()`, `show($filename)`, `raw($filename)` | CA-1, CA-4 |
| T002 | `index()`: leer archivos `reports/*.json` del disco `experimental`, retornar metadata (filename, distance_mode, generated_at, strategy count, schema) | CA-3 |
| T003 | `show($filename)`: parsear JSON, retornar vía `ComparisonReportResource` | CA-1, CA-2 |
| T004 | `raw($filename)`: retornar JSON crudo con Content-Type application/json para inspección | CA-4 |
| T005 | Sanitización de filenames: `basename()`, allowlist de extensión `.json`, validación de existencia | Seguridad |
| T006 | Crear `ComparisonReportResource.php` que transforme el schema interno a representación estable | CA-2 |
| T007 | Agregar rutas en `routes/api.php`: `GET /api/experimental/reports`, `GET /api/experimental/reports/{filename}`, `GET /api/experimental/reports/{filename}/raw` | CA-3, CA-4 |

**Checkpoint**: Los 12 reportes son listados; un reporte individual se consulta; el JSON crudo es accesible.

## H1 — Frontend: tipos y API

| Tarea | Descripción | CA |
|---|---|---|
| T008 | Instalar `recharts` en `frontend/` | CA-8 |
| T009 | Agregar tipos TypeScript en `lib/api.ts`: `ComparisonReport`, `StrategyData`, `Aggregates`, `SelectionVerdict`, `ProjectionEvidence` | — |
| T010 | Agregar métodos API en `lib/api.ts`: `comparisonReportsApi.list()`, `.get(filename)`, `.rawUrl(filename)` | CA-3, CA-4 |
| T011 | Extraer `n()` helper a `lib/format.ts` (elimina duplicación en 3 archivos) | Refactor |

**Checkpoint**: recharts instalado; tipos definidos; API client funcional.

## H2 — Dashboard comparativo

| Tarea | Descripción | CA |
|---|---|---|
| T012 | Crear página `/experiments/comparison/page.tsx` (listado de reportes disponibles) | CA-3 |
| T013 | Crear componente `ComparisonReportCard` (tarjeta en listado, patrón `ExperimentCard`) | — |
| T014 | Crear página `/experiments/comparison/[id]/page.tsx` (dashboard completo) | CA-5, CA-6, CA-7 |
| T015 | Crear componente `StrategyTable` (tabla ordenable de estrategias con métricas) | CA-5 |
| T016 | Crear componente `MetricBarChart` (gráfico de barras M-7/M-8/M-9 con recharts) | CA-6 |
| T017 | Crear componente `VerdictCard` (veredicto CA-12 por estrategia, incluido "ninguna pasa") | CA-7 |
| T018 | Crear componente `InstanceFilter` (filtro por seed de instancia) | — |
| T019 | Agregar enlace "Comparación" en nav bar de `layout.tsx` | — |
| T020 | Verificar que recharts funciona con Next.js 14 (SSR disabled si es necesario) | CA-8 |

**Checkpoint**: Dashboard completo con tabla, gráficos, veredicto y filtros.

## H3 — Verificación y cierre

| Tarea | Descripción | CA |
|---|---|---|
| T021 | Verificar: los 12 reportes de SPEC-010 son listados por la API | CA-3 |
| T022 | Verificar: el dashboard muestra datos correctos para el reporte más reciente | CA-5, CA-6, CA-7 |
| T023 | Verificar: el JSON crudo es accesible y descargable | CA-4 |
| T024 | Verificar: no hay regresiones en páginas existentes (`/experiments`, `/evaluations`, `/map`) | — |
| T025 | Actualizar SPEC-011: agregar referencia a SPEC-012 en H4 (cierre condicionado) | — |
| T026 | Actualizar AGENTS.md: counters, SPEC-012 activa | — |

**Checkpoint**: Todo funcional; SPEC-011 referenciada; documentación actualizada.

## Notas de implementación

- El controller NO toca la BD; lee únicamente del disco `experimental`.
- El Resource desacopla el schema interno del frontend; cambios futuros en el JSON se absorben en el Resource.
- recharts se carga con `next/dynamic` y `{ ssr: false }` (mismo patrón que Leaflet).
- El JSON crudo (`/raw`) es para inspección y trazabilidad, no para consumo del frontend.
- La navegación extiende `/experiments` coherentemente; no crea una sección paralela.
