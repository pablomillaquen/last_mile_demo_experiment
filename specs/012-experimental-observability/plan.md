# SPEC-012 — Observabilidad Experimental · Plan

**Status**: En planificación (2026-08-20)

**Objetivo**: Crear la primera infraestructura de observabilidad experimental, utilizando los reportes comparativos de SPEC-010 como primer tipo de artefacto soportado.

**Decisión**: D028 — Observabilidad experimental (research/decisiones.md)

## Contexto técnico

### Backend actual

- **Reportes comparativos**: `ComparisonReporter::build()` genera un JSON con schema `SPEC-010 comparison report v1`. Se persiste en `storage/app/experimental/reports/` via `ComparisonReporter::persist()` con nombre `reports/comparison_{mode}_{Ymd_His}.json`.
- **Disco experimental**: `config/filesystems.php` define el disco `experimental` con `root: storage_path('app/experimental')`, `serve: false`.
- **No hay API**: No existe controller ni ruta que lea los JSONs del disco experimental. Los reportes son accesibles solo por artisan commands.
- **Patrón de controller existente**: `ExperimentController::asset()` y `EvaluationController::file()` sirven artefactos desde disco con sanitización de filenames, allowlist de extensiones, y MIME mapping.

### Frontend actual

- **No hay librería de gráficos**: No hay recharts, chart.js, ni d3 instalados.
- **No hay tipos TypeScript para comparación**: No existen `ComparisonReport`, `StrategyComparison`, etc.
- **Patrones reutilizables**: `MetricCard` (inline en evaluations), tabla ordenable (inline), `n()` helper (duplicado), ReactMarkdown.
- **Navegación**: Nav bar horizontal con 9 enlaces. Sin estado activo.

## Principios aplicables

| Principio | Aplicación |
|---|---|
| I. Evidencia antes de solución | El controller lee artefactos existentes, no crea datos nuevos |
| II. Decisiones medibles | CA-1..CA-8 con verificación específica |
| IV. Modelado de escenario real | El frontend muestra el experimento tal como fue ejecutado |
| VII. Conocimiento reutilizable | Infraestructura transversal, no pantalla específica |
| VIII. Docker First | Frontend y backend corren en Docker |

## Decisiones pre-registradas

| Decisión | Valor | Justificación |
|---|---|---|
| Fuente de datos | JSONs en disco (no BD) | D024: artefactos congelados independientes de BD |
| Primer tipo soportado | `ComparisonReporter` schema | Primer adaptador, no límite conceptual |
| Navegación | Sub-ruta de `/experiments` | Coherente con estructura existente |
| Gráficos | `recharts` | React-native, declarativa, compatible con Next.js 14 |
| JSON crudo | Accesible para inspección, desacoplado del frontend | Resource como capa intermedia |
| Alcance visual | Dashboard comparativo, no corrida individual | estrategia → métricas → criterio → veredicto |

## Hitos

| Hito | Propósito | Actividades clave |
|---|---|---|
| **H0** | Infraestructura backend | Controller + Resource + rutas para reportes comparativos |
| **H1** | Frontend: tipos y API | Tipos TypeScript, API client, instalación de recharts |
| **H2** | Dashboard comparativo | Páginas y componentes del dashboard |
| **H3** | Verificación y cierre | Verificar los 12 reportes, integración con SPEC-011 |

## Validación

### Técnica
- El controller lee únicamente del disco experimental (no toca BD)
- El Resource transforma el schema interno a una representación estable
- recharts se integra correctamente con Next.js 14 (SSR disabled para charts)

### Funcional
- Los 12 reportes de SPEC-010 son listados y consultables
- El dashboard muestra tabla, gráficos y veredicto correctamente
- El JSON crudo es accesible vía `/raw`
- La navegación funciona sin regresiones en páginas existentes

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| El schema del JSON cambia en el futuro | Medio | El Resource define capa estable; cambios se absorben ahí |
| recharts incompatible con Next.js 14 | Bajo | recharts funciona con SSR disabled, patrón ya usado con Leaflet |
| La navegación se vuelve confusa | Bajo | `/experiments/comparison` es genérico, no específico de SPEC-010 |

## Entregables

### Backend
- `ExperimentalReportController.php` (index, show, raw)
- `ComparisonReportResource.php`
- Rutas en `routes/api.php`

### Frontend
- Tipos TypeScript en `lib/api.ts`
- Métodos API en `lib/api.ts`
- Página `/experiments/comparison` (listado)
- Página `/experiments/comparison/[id]` (dashboard)
- Componentes: `ComparisonReportCard`, `StrategyTable`, `MetricBarChart`, `VerdictCard`, `InstanceFilter`
- Instalación de `recharts`

### Documentación
- Actualización de SPEC-011 (dependencia H4)
- Actualización de AGENTS.md
