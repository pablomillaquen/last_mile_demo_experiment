# Plan de Implementación — SPEC-010: Evaluación experimental de estrategias de asignación automática

**Branch**: `010-assignment-strategies`
**Spec**: `specs/010-assignment-strategies/spec.md`
**Checklist**: `specs/010-assignment-strategies/checklists/requirements.md`
**Created**: 2026-08-01

## Technical Context

### Stack

| Capa | Tecnología | Versión |
|------|-----------|---------|
| API | Laravel (backend Docker) | 12 / PHP 8.2 |
| Datos | PostgreSQL 16 + evaluation.json | — |
| Ruteo | OSRM v5.27 (OpenStreetMap, batch `table`) | — |
| Frontend | NextJS (solo lectura de reportes) | 14 |
| ML/Stats | PHP puro (sin dependencias nuevas) | — |

### Arquitectura actual (SPEC-008/009)

```
backend/app/Services/
├── MeasurementService.php        (construye route_legs desde DB; NO asigna)
├── MetricsCalculatorService.php  (métricas SPEC-003: cluster_radius, balance_index...)
├── DistanceService.php           (OSRM vial, SPEC-006/007)
backend/database/seeders/
├── RouteMeasurementDemoSeeder.php  (asignación determinista por centroides — BL-T)
└── RandomAssignmentSeeder.php      (asignación aleatoria — BL-C, SPEC-002)
backend/app/Http/Controllers/EvaluationController.php
  └── metadata: 'algorithm' => 'unknown'   ← hoy no existe algoritmo
```

**Punto crítico**: el motor mide lo que ya está en DB. Para evaluar una estrategia el runner debe
producir una **asignación** (`route → paquetes`) sin tocar los seeders, y el evaluador debe
computar métricas sobre esa asignación.

### Estado heredado crítico

- **H001/H005/H006 + PI-005**: la medición actual asume rutas asignadas; nadie asigna. El harness
  de SPEC-010 es la primera pieza de asignación real del motor.
- **D006/D021**: dominio experimental = Gran Valparaíso; Santiago queda como validación externa.
- **D020**: tres baselines semánticamente distintos (operacional / técnico / control). El seeder NO
  es el objetivo del negocio, es un control reproducible.
- **D016**: prohíbe n=1 → benchmark ≥10 instancias.
- **D002**: determinismo en todo el pipeline.

### Flujo de datos (nuevo pipeline experimental)

```
instance (seed, N paquetes, depósito, dominio Valparaíso)
   └─> AssignmentStrategy.assign(instance, dist_matrix, params)
        └─> assignment { route_id → [delivery_ids] }
             └─> SequencerNeutro (fijo, idéntico a todas)
                  └─> route legs + tour vial (DistanceService batch/caché)
                       └─> MetricsCalculator (SPEC-003 reutilizado + M7–M11)
                            └─> corrida persistida {strategy, params, seed, version}
                                 └─> reporte comparativo (agregados por estrategia/familia)
```

El pipeline **no toca las evaluaciones existentes**: escribe en estructuras nuevas o en
`evaluation.json` con metadata completa (RF-5, RF-6, HU-6), manteniendo backward compatibility.

### Nuevos datos requeridos

- Tabla o estructura `assignment_runs`: strategy, family, params (json), instance_seed, n_packages,
  version, timestamps.
- Tabla o estructura `benchmark_instances`: seed, params, coordenadas de paquetes y depósito.
- Metadata de estrategia completa en el reporte (`algorithm` real, no `'unknown'`).

### Dependencias externas

- OSRM endpoint `table` en modo batch (ya disponible en el stack de SPEC-006).
- Librerías de clustering/heurísticas: evaluar **implementaciones en PHP puras** (sin dependencias
  nuevas) o reimplementaciones internas ligeras (K-Means, Sweep, Clarke-Wright, DBSCAN son
  implementables en ~100-300 líneas). Decisión en tareas de H3/H4.
- No se requieren nuevas dependencias npm.

### Integraciones existentes que se extienden

- **MetricsCalculatorService** — se reutiliza tal cual para M1–M6 (V-revalidación).
- **DistanceService** — se extiende con batch/caché (RF-7).
- **EvaluationController** — sin cambios obligatorios; el reporte experimental es un comando/artefacto
  aparte del flujo de visualización.

---

## Constitution Check

### I. Evidencia Antes de Solución
**Cumple**: ninguna estrategia se promueve sin correr el benchmark completo. HYP-010-01 se prueba o
refuta con datos, no por preferencia.

### II. Decisiones Medibles
**Cumple**: decisión experimental de distancias (vial batch vs geodésica penalizada), presupuesto
diario y secuenciador neutro quedan registrados como decisiones/supuestos medibles.

### III. Complejidad Incremental
**Cumple**: primero se mide asignación (esta spec); el orden intra-ruta (VRP) es SPEC-011. El
harness queda para reutilizar, no se dispara hacia producción prematuramente.

### IV. Modelado de Escenarios Reales
**Cumple**: dominio Valparaíso; métricas de tiempo y factibilidad con presupuesto diario; benchmark
cubre distribuciones concentradas/dispersas/mixtas.

### V. Optimizaciones Comparables
**Cumple**: condiciones idénticas para todas las estrategias (D018); secuenciador neutro fijo; el
único grado de libertad es la asignación.

### VI. Visualización como Análisis
**Aplica parcialmente**: se reutiliza la visualización SPEC-008/009 para inspección manual de
asignaciones, pero la decisión central sale de métricas agregadas, no del mapa.

### VII. Conocimiento Reutilizable
**Cumple**: las estrategias son plugins; el harness y el benchmark son framework para SPEC-011 y
futuras intervenciones.

### VIII. Docker First
**Cumple**: todo corre en el entorno Docker existente; el reporte se genera vía artisan/CLI o API
de diagnóstico, sin dependencias locales.

### Resultado de Gates
Todos los gates pasan. SPEC-010 es plenamente experimental (D018) y se mide de punta a punta.

---

## Arquitectura de Componentes

```
backend/app/Experimental/
├── Contracts/AssignmentStrategy.php      (interface RF-1)
├── Benchmark/InstanceGenerator.php       (RF-3: seeds fijas, Valparaíso)
├── Benchmark/Instance.php                (paquetes + depósito + metadata)
├── Sequencer/NeutralTourSequencer.php    (RF-4: orden fijo, p. ej. nearest-neighbor)
├── Runner/AssignmentRunner.php           (RF-5: estrategia × instancia → corrida)
├── Evaluator/AssignmentEvaluator.php     (RF-6: M1–M6 reuse + M7–M11)
├── Distances/BatchRoadDistanceProvider.php (RF-7: OSRM table + caché)
├── Distances/PenalizedGeodesicFallback.php (RF-7: fallback con penalización TDI)
├── Report/ComparisonReporter.php         (RF-8: media/mediana/desv + criterio de selección)
└── Strategies/
    ├── Baselines/DeterministicSeederBaseline.php   (BL-T)
    ├── Baselines/RandomControlBaseline.php         (BL-C)
    ├── Partitioning/KMeansStrategy.php             (A1)
    ├── Partitioning/BalancedKMeansStrategy.php     (A2)
    ├── RouteBuilding/SweepStrategy.php             (B1)
    ├── RouteBuilding/ClarkeWrightStrategy.php      (B2)
    └── RouteBuilding/NearestNeighborStrategy.php     (B3)
```

> **Nota de extensibilidad**: DBSCAN/HDBSCAN se excluyen de esta primera comparación
> (metodológico, ver spec.md §5) pero la arquitectura de plugins permite registrarlos después
> sin tocar runner/evaluador (SPEC-010B o experimento posterior).

### Estado compartido (extendido)

- Persistencia de corridas (`assignment_runs`) e instancias (`benchmark_instances`).
- Caché de matrices de distancia vial (por conjunto de coordenadas + hash).
- Reportes en `storage/app/experimental/` (json/csv) versionables en git.

### Flujo de datos extendido

1. `php artisan experimental:benchmark --seed=X --n=300` → instancia persistida.
2. `php artisan experimental:run --strategy=all` → runner ejecuta toda estrategia × toda instancia.
3. `php artisan experimental:report` → compara agregados, escribe hallazgos crudos (json/csv).

---

## Estados de hitos

- **H0 — Benchmark**: generador de instancias deterministas del benchmark **congelado** (spec.md §4):
  10 de comparación (2 concentradas 150, 2 concentradas 300, 2 mixtas 300, 2 dispersas 500,
  2 muy dispersas 500) + 3 de calibración excluidas, Valparaíso, depósito fijo, seeds fijas.
  Criterio: regenerar produce coordenadas idénticas (CA-2).
- **H1 — Harness**: `AssignmentStrategy`, runner, secuenciador neutro, evaluador con M1–M6
  reutilizados (CA-4).
- **H2 — Baselines**: BL-T (seeder) y BL-C (aleatorio) instrumentados como estrategias (CA-1).
- **H3 — Distancias viales**: `table` batch + caché + fallback geodésico penalizado (CA-6).
- **H4 — Calibración + Familia A**: protocolo de calibración común (parámetros por defecto,
  búsqueda sobre las 3 instancias de calibración excluidas, congelamiento pre-registrado — CA-11)
  + K-Means (k-means++ determinista) y Balanced K-Means (CA-1, CA-3). **M-10**: se decide aquí la
  definición matemática formal de la compacidad intra-cluster (D022: medoid / punto minimizador vial /
  centroide geográfico proyectado), registrada como decisión formal antes de implementar el evaluador.
- **H5 — Familia B**: Sweep (barrido angular, corte por capacidad), Clarke-Wright (construcción
  paralela, ahorros viales, fusión por capacidad), Nearest Neighbor (CA-1, CA-3).
- **H6 — Ejecución completa**: corrida total (7 estrategias × 10 instancias de comparación) + reporte
  (CA-3, CA-7, CA-8).
- **H7 — Análisis**: agregados (media/mediana/desviación) **por estrategia** (familias solo para
  exploración), aplicación del criterio de selección pre-registrado a nivel estrategia (CA-12),
  prueba de HYP-010-01 (a nivel familia), contraste interno de familia B (Clarke-Wright usa red vial
  durante la construcción vs Sweep/Nearest geométricos), hallazgos H019+.
- **H8 — Evidencia y cierre**: checklist, decisiones (D020/D021 aplicadas), evidence-matrix,
  documento técnico, definición de SPEC-011.

## Estrategia de implementación

1. **Backend-first**: todo el harness en Laravel (artisan commands), sin UI.
2. **Reutilizar antes que crear**: M1–M6 salen de `MetricsCalculatorService`; vial de `DistanceService`.
3. **Baselines primero** (H2) para fijar el contrato antes de las estrategias reales.
4. **Distancias vial en H3** antes de las familias, para que A/B compitan sobre la misma base (D018).
5. **Calibración común antes de las familias** (H4): parámetros por defecto + subconjunto de
   calibración excluido + congelamiento pre-registrado; el criterio de selección (umbral +
   consistencia) se fija aquí también (CA-11, CA-12).
6. **Determinismo desde el día 1**: seed explícita en cada comando (D002).
7. Documentación y evidencia **al final de cada hito**, no acumuladas.

## Validación

### Técnica
- Determinismo: ejecutar dos veces el mismo comando → salidas byte-idénticas (CA-7).
- Consistencia de métricas: M1–M6 sobre una asignación BL-T debe coincidir con el cálculo SPEC-003
  actual (CA-4, V-revalidación H001–H006).
- Idoneidad vial: comparar fallback geodésico vs vial en un subset (H007–H012).
- Calibración: verificar que las instancias de calibración están excluidas de la corrida principal
  y que los parámetros quedaron congelados en metadata antes de la comparación (CA-11).

### Funcional
- Corrida end-to-end: benchmark (3 instancias de prueba) → 7 estrategias → reporte con anclas.
- Aplicación del criterio de selección: reproducir el cálculo (umbral + consistencia) sobre el
  reporte (CA-12).
- Inspección manual de una asignación en la visualización SPEC-008/009 para sanidad visual.

### Estadística
- Reporte con media, mediana y desviación **por estrategia** (familias solo para exploración) (RF-8).
- Criterio pre-registrado a nivel estrategia: mejora media sobre el mejor baseline ≥ umbral práctico
  (definido en H4) y consistencia en la mayoría de las instancias (≥70% salvo decisión documentada en H4).
- Las amenazas a la validez (interna/externa/constructo/conclusión) se declaran en spec.md y se
  discuten en H7/H8 como parte de la evidencia.

### Rendimiento
- Medir tiempo de corrida vial (PI-012): batch `table` vs consulta a paquete.
- Verificar escala a 500 paquetes (PI-015, RNF-2).

### Compatibilidad
- Evaluaciones históricas intactas (el pipeline experimental es aparte).

## Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|--------|---------|-----------|
| Modo vial demasiado lento para 500×500 matriz | Alto | Batch `table` + caché + reducción de instancias de validación vial |
| PHP sin librerías de clustering maduras | Medio | Reimplementaciones internas ligeras y testeadas (K-Means/Sweep/Clarke-Wright son simples) |
| Efecto del secuenciador neutro domina el costo vial | Medio | El secuenciador es fijo e idéntico; M-9 se reporta como "tour con secuenciador neutro"; SPEC-011 resuelve el orden real |
| Comparación injusta por parámetros mal calibrados | Alto | Protocolo de calibración común (subconjunto excluido, congelamiento pre-registrado) + registro en metadata (D018, CA-11) |
| Selección post-hoc por re-interpretación de resultados | Alto | Criterio de selección pre-registrado en H4 (umbral + consistencia), aplicado mecánicamente (CA-12) |
| Bloqueo por no poder medir BL-O | Bajo | BL-O se documenta como objetivo (S4); se mide en trabajo futuro |

## Entregables

### Backend (harness experimental)
- Contracts + benchmark + sequencer + runner + evaluator + distance providers + report.
- 7 estrategias (2 baselines + 2 particionado + 3 construcción).
- Comandos artisan: `experimental:benchmark`, `experimental:run`, `experimental:report`.

### Evidencia
- Reportes crudos en `storage/app/experimental/` (json/csv) versionados.
- Registro de calibración (rango explorado, métrica de ajuste, parámetros finales) y criterio
  de selección pre-registrado (umbral + consistencia).
- Hallazgos H019+ con prueba/refutación de HYP-010-01.
- Decisiones aplicadas (distancias, presupuesto, secuenciador, calibración, estrategia seleccionada).
- actualización de `research/evidence-matrix.md`.
- Documento técnico comparativo (base del whitepaper, Programa B).

## Referencias

- `specs/010-assignment-strategies/spec.md` — especificación (RFs/CA).
- `research/decisiones.md` — D016, D018, D020, D021.
- `research/preguntas-investigacion.md` — PI-005, PI-012, PI-013/014, PI-015, PI-019.
- `research/hallazgos.md` — H001–H012 (asignación y distancias), H019+ (nuevos).
- SPEC-003 (métricas), SPEC-006/007 (red vial OSRM), SPEC-008/009 (visualización).
