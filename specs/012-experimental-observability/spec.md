# SPEC-012 — Observabilidad Experimental

**Status**: Draft (en planificación)

**Fecha de inicio**: 2026-08-20

**Documentos de planificación**: plan.md · tasks.md · checklists/requirements.md

## Contexto

SPEC-010 produjo evidencia experimental rica (12 reportes comparativos JSON) con veredicto de selección CA-12, pero ninguno es observable desde el frontend. Las evaluaciones operacionales de SPEC-003/004 sí tienen representación visual completa. Esta asimetría revela que el sistema no tiene una infraestructura general de observabilidad experimental.

D028 establece que todo experimento o evaluación ejecutado como parte de una SPEC y que produzca artefactos de evidencia debe disponer de una representación observable en el frontend, vinculada a dichos artefactos.

## Hipótesis

No aplica — esta es una SPEC de infraestructura, no de investigación.

## Objetivo

Crear la primera infraestructura de observabilidad experimental, utilizando los reportes comparativos de SPEC-010 como primer tipo de artefacto soportado.

## Alcance

### Dentro de alcance

- API para exponer reportes comparativos existentes (JSON en `storage/app/experimental/reports/`)
- Dashboard comparativo para inspectar resultados: tabla de estrategias, gráficos M-7/M-8/M-9, veredicto CA-12, filtros por instancia
- Contrato de observabilidad experimental (10 campos mínimos)
- Extensión de la navegación existente (`/experiments/comparison`)
- Acceso al JSON crudo para inspección y trazabilidad

### Fuera de alcance

- Visualización de corridas individuales con mapa (responsabilidad de `/evaluations/[id]`)
- Modificación de reportes existentes para adaptarlos al frontend
- Soporte para otros tipos de artefactos experimentales (futuras SPECs lo heredarán)
- Análisis estadístico avanzado o tests de significancia en el frontend

## Contrato de observabilidad experimental

Un experimento observable debe poder responder como mínimo:

| # | Campo | Descripción |
|---|---|---|
| 1 | Identidad | Nombre, SPEC origen, fecha de generación |
| 2 | Pregunta | Pregunta/hipótesis que investiga |
| 3 | Benchmark | Dataset o datos utilizados |
| 4 | Condiciones | Parámetros congelados, dominio, modo de distancia |
| 5 | Métodos | Métodos/estrategias comparados |
| 6 | Métricas | Métricas producidas y sus direcciones (lower/higher-is-better) |
| 7 | Resultados | Agregados por método (mean, median, stddev) |
| 8 | Criterio | Criterio de evaluación aplicado (umbral, consistencia) |
| 9 | Veredicto | Resultado del criterio por método |
| 10 | Evidencia | Artefacto que respalda (enlace al JSON) |

No todo esto aparece en una única pantalla; la información debe estar disponible para el investigador (detallable, descargable).

## Artefactos existentes de SPEC-010

Verificados en `storage/app/experimental/reports/`:

| Tipo | Cantidad | Contenido |
|---|---|---|
| `comparison_vial_*.json` | 9 | 7 estrategias × 10 instancias, veredicto CA-12 |
| `comparison_geodesic_*.json` | 2 | Misma estructura, modo geodésico |
| `sensitivity_vial_*.json` | 1 | Análisis de sensibilidad de presupuesto |
| **Total** | **12** | |

El reporte más reciente es `comparison_vial_20260802_004049.json` (66 KB).

## Arquitectura

```
Artefacto experimental (JSON congelado, D024, fuente de verdad)
       │
       ▼
ExperimentalReportController
  ├── index()  → metadata de reportes disponibles
  ├── show()   → reporte via ComparisonReportResource
  └── raw()    → JSON crudo (inspección/trazabilidad)
       │
       ▼
ComparisonReportResource (representación estable, desacoplada del schema interno)
       │
       ▼
Frontend
  /experiments/comparison          → listado de reportes
  /experiments/comparison/[id]     → dashboard comparativo completo
    ├── Header (identidad, pregunta, benchmark)
    ├── StrategyTable (ordenable, métricas principales)
    ├── MetricBarChart (recharts, M-7/M-8/M-9)
    ├── VerdictCard (veredicto CA-12 por estrategia)
    ├── InstanceFilter (filtro por seed de instancia)
    └── Evidencia (enlace a JSON crudo para inspección)
```

## Métricas de éxito

| ID | Métrica | Objetivo |
|---|---|---|
| MS-1 | Los 12 reportes existentes son listados por la API | 100% |
| MS-2 | El dashboard muestra tabla + gráficos + veredicto | Funcional |
| MS-3 | El JSON crudo es accesible para inspección | Funcional |
| MS-4 | La navegación extiende `/experiments` coherentemente | Sin regresiones |

## Criterios de aceptación

| CA | Descripción | Verificación |
|---|---|---|
| CA-1 | El controller lee JSONs del disco experimental (no BD) | Revisión de código |
| CA-2 | El Resource desacopla el schema interno del frontend | Revisión de código |
| CA-3 | Los 12 reportes de SPEC-010 son listados | GET /api/experimental/reports |
| CA-4 | El endpoint `/raw` retorna el JSON crudo | GET /api/experimental/reports/{filename}/raw |
| CA-5 | El dashboard muestra la tabla comparativa completa | Inspección visual |
| CA-6 | Los gráficos M-7/M-8/M-9 se renderizan correctamente | Inspección visual |
| CA-7 | El veredicto CA-12 se muestra explícitamente (incluido "ninguna pasa") | Inspección visual |
| CA-8 | recharts funciona con Next.js 14 | npm run build sin errores |

## Amenazas a la validez

| Amenaza | Mitigación |
|---|---|
| El schema del JSON cambia en el futuro | El Resource define una capa estable; cambios en el schema se absorben en el Resource, no en el frontend |
| Un reporte corrupto rompe la API | Validación de JSON al leer; retornar 404/500 con mensaje claro |
| La navegación se vuelve confusa con muchas SPECs | `/experiments/comparison` es un patrón genérico, no específico de SPEC-010 |

## Regla de evolución

SPEC-012 establece infraestructura transversal. Cualquier nueva SPEC que produzca reportes comparativos con el mismo schema (o un schema compatible) se visualiza sin cambios en la infraestructura. Si un tipo de experimento requiere una visualización diferente, se extiende el controller con un nuevo adaptador, no se crea una nueva SPEC de infraestructura.

## Dependencias

- D024: artefactos congelados independientes de la BD
- D028: observabilidad experimental
- SPEC-010: fuente de los 12 reportes existentes
- SPEC-011: depende de SPEC-012 para su cierre (H4)
