---
description: "Task list for SPEC-010: Evaluación experimental de estrategias de asignación automática"
---

# Tasks: SPEC-010 — Evaluación experimental de estrategias de asignación automática

**Input**: Design documents from `specs/010-assignment-strategies/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/

**Tests**: Comandos artisan deterministas + consistencia de métricas vs SPEC-003 (CA1–CA12 en spec.md).

**Organization**: Tasks grouped by hito (H0–H8) del plan, cada hito es un incremento validable independientemente.

---

## Phase 1: Benchmark de instancias (H0)

**Purpose**: Generador determinista del benchmark congelado (spec.md §4): 10 instancias de comparación + 3 de calibración, en Gran Valparaíso, depósito fijo, seeds fijas.

**⚠️ CRITICAL**: Sin instancias deterministas no hay comparación válida (D002, D016).

- [x] T001 Crear `Benchmark/Instance.php` — value object con `seed`, `n_packages`, `deliveries[]`, `depot`, `distribution`, `domain=valparaiso`

- [x] T002 Crear `Benchmark/InstanceGenerator.php` — genera coordenadas deterministas (PRNG con seed fija) en bounding box de Gran Valparaíso; distribuciones: concentrada, dispersa, muy dispersa, mixta

- [x] T003 Definir el set oficial congelado: 10 instancias de comparación (2 concentradas 150, 2 concentradas 300, 2 mixtas 300, 2 dispersas 500, 2 muy dispersas 500) + 3 de calibración excluidas (1 concentrada 200, 1 mixta 350, 1 dispersa 500) con seeds distintas; depósito fijo (bodega actual del seeder)

- [x] T004 Comando artisan `experimental:benchmark --seed=X --n=300` — persiste instancia en `benchmark_instances`

- [x] T005 Verificar determinismo: regenerar la misma instancia produce coordenadas idénticas (CA-2)

**Checkpoint**: `experimental:benchmark` reproduce coordenadas idénticas con la misma seed. Benchmark congelado (10+3) creado y registrado.

---

## Phase 2: Harness — interfaz, runner, secuenciador, evaluador (H1)

**Purpose**: Contrato `AssignmentStrategy` + ejecución + secuenciador neutro + métricas M1–M6 reutilizadas.

**⚠️ CRITICAL**: Este contrato fija la comparabilidad (D018); todo lo demás depende de él.

- [x] T006 Crear `Contracts/AssignmentStrategy.php` — `assign(Instance, DistanceMatrix, params): Assignment`

- [x] T007 Crear `Runner/AssignmentRunner.php` — ejecuta estrategia × instancia → persiste `assignment_runs` con metadata (strategy, family, params, seed, version) [HU-6]

- [x] T008 Crear `Sequencer/NeutralTourSequencer.php` — orden fijo (nearest-neighbor desde depósito) aplicado por igual a toda asignación; NO pretende aproximar el TSP óptimo (S1) [RF-4]

- [x] T009 Crear `Evaluator/AssignmentEvaluator.php` — reutiliza `MetricsCalculatorService` para M1–M6 (sin reimplementar) + agrega M7–M11

- [x] T010 Persistencia: tablas/estructura `assignment_runs` y `benchmark_instances` (migración) sin tocar evaluaciones existentes

- [x] T011 Verificar consistencia: M1–M6 de una asignación BL-T deben coincidir con el cálculo SPEC-003 actual (CA-4, V-revalidación H001–H006)

**Checkpoint**: runner ejecuta cualquier estrategia y produce corridas con metadata completa. M1–M6 coinciden con SPEC-003.

---

## Phase 3: Baselines BL-T y BL-C (H2)

**Purpose**: Instrumentar el seeder actual (técnico) y el aleatorio (control) como estrategias del harness.

**⚠️ CRITICAL**: Los baselines se fijan antes de las estrategias reales para validar el contrato con entradas conocidas (D020).

- [x] T012 [US1] Crear `Strategies/Baselines/DeterministicSeederBaseline.php` (BL-T) — replica la lógica de asignación de `RouteMeasurementDemoSeeder` como estrategia

- [x] T013 [US1] Crear `Strategies/Baselines/RandomControlBaseline.php` (BL-C) — adapta `RandomAssignmentSeeder` como estrategia

- [x] T014 [US1] Registrar BL-T y BL-C en el runner; ejecutar sobre 3 instancias de prueba

**Checkpoint**: BL-T produce asignaciones idénticas al seeder actual; BL-C es aleatorio con seed reproducible. Reporte con anclas funcional.

---

## Phase 4: Distancias viales batch + fallback (H3)

**Purpose**: Costo vial real (OSRM `table`) con caché y fallback geodésico penalizado.

**⚠️ CRITICAL**: Sin red vial no se mide HYP-010-01 sobre el terreno real (H007–H012).

- [x] T015 [US5] Crear `Distances/BatchRoadDistanceProvider.php` — agrupa llamadas OSRM `table` por conjuntos de coordenadas + caché por hash [RF-7, RNF-3]

- [x] T016 [US5] Crear `Distances/PenalizedGeodesicFallback.php` — geodésica con penalización TDI documentada, usado solo si el modo vial no responde [RF-7, H012] *(integrado en `BatchRoadDistanceProvider`: fallback por par en la misma clase, duración null cuando no hay vial)*

- [x] T017 [US5] Configurar selección de proveedor (vial default / geodésico fallback) registrada como decisión experimental [CA-10] *(binding en `AppServiceProvider`)*

- [x] T018 Verificar rendimiento: tiempo de una matriz 300×300 vial vs geodésica (aporta a PI-012)

**Checkpoint**: matriz vial por lotes con caché; fallback documentado; rendimiento medido.

---

## Phase 5: Calibración común de parámetros (H4)

**Purpose**: Evitar favorecer a una estrategia mediante ajustes manuales (D018). Los parámetros se fijan antes de la corrida principal y quedan registrados.

**⚠️ CRITICAL**: Sin este paso, la comparación puede estar sesgada por calibración desigual (CA-11, CA-12).

- [x] T019 [US5] Definir protocolo de calibración común: parámetros por defecto documentados por estrategia (K-Means inicialización k-means++/convergencia/iteraciones; Balanced tolerancia de capacidad; Sweep punto inicial/corte; Clarke-Wright variante paralela/criterio merge; Nearest Neighbor regla de inserción), búsqueda exploratoria única, métrica de ajuste común, subconjunto de calibración = **las 3 instancias de calibración (spec.md §4), excluidas** de la corrida principal

- [x] T020 [US5] Fijar y congelar: valores finales de parámetros + umbral práctico y porcentaje de consistencia del criterio de selección, registrados en metadata **antes** de la corrida comparativa [CA-11, CA-12]

- [x] T020b [US5] **Decidir la definición matemática formal de M-10** (compacidad intra-cluster): elegir entre medoid / punto minimizador de distancia vial / centroide geográfico proyectado (u otra equivalente) y registrarla como decisión formal (D022), sin usar el término ambiguo "centroide vial". El implementador del evaluador aplica la definición registrada sin interpretarla [CA-10, D022]

**Checkpoint**: parámetros congelados y pre-registrados; instancias de calibración excluidas del benchmark comparativo; M-10 con definición matemática formal (D022).

---

## Phase 6: Familia A — Particionado geográfico (H4)

**Purpose**: K-Means y Balanced K-Means (K fijo = flota).

- [x] T021 [US1] Implementar `KMeansStrategy.php` (A1) — inicialización k-means++ determinista (seed), convergencia por cambio de inercia o 100 iteraciones, K = 4 (flota)

- [x] T022 [US1] Implementar `BalancedKMeansStrategy.php` (A2) — capacidad por vehículo (4 rutas, balance de paquetes)

- [x] T023 [US1] Registrar A1–A2 en el runner; ejecutar sobre 3 instancias de prueba; verificar determinismo

**Checkpoint**: las 2 estrategias A corren y producen asignaciones deterministas dentro del dominio.

---

## Phase 7: Familia B — Construcción de rutas (H5)

**Purpose**: Sweep, Clarke-Wright/Savings, Nearest Neighbor.

- [x] T024 [US1] Implementar `SweepStrategy.php` (B1) — barrido angular desde el depósito (punto inicial 0°); corte por capacidad (ceil(N/4))

- [x] T025 [US1] Implementar `ClarkeWrightStrategy.php` (B2) — construcción **paralela** con ahorros sobre distancias viales; fusiona rutas solo si no excede capacidad (ceil(N/4)). Es la estrategia que usa la red vial *durante* la construcción (cláusula central de HYP-010-01)

- [x] T026 [US1] Implementar `NearestNeighborStrategy.php` (B3) — construcción ruta a ruta insertando el paquete más cercano al último punto, hasta capacidad (ceil(N/4))

- [x] T027 [US1] Registrar B1–B3 en el runner; ejecutar sobre 3 instancias de prueba; verificar determinismo

**Checkpoint**: las 3 estrategias B corren sobre la misma base vial que A (D018).

---

## Phase 8: Ejecución completa del benchmark (H6)

**Purpose**: Corrida total (7 estrategias × 10 instancias de comparación) + reporte comparativo.

- [x] T028 [US3] Comando `experimental:run --strategy=all` — ejecuta todo el grid y persiste corridas [CA-3]

- [x] T029 [US3] Verificar determinismo de corrida completa: dos ejecuciones → resultados idénticos (CA-7, RNF-1)

- [x] T030 [US4] Crear `Report/ComparisonReporter.php` — agregados (media/mediana/desviación) por estrategia y familia, anclas BL-T/BL-C, aplicación del criterio de selección [RF-8, CA-8, CA-12]

- [x] T031 [US4] Generar reporte completo y persistir artefactos (json/csv) en `storage/app/experimental/` versionados

**Checkpoint**: grid completo ejecutado y reporte comparativo generado con anclas.

---

## Phase 9: Análisis de resultados (H7)

**Purpose**: Probar/refutar HYP-010-01, aplicar el criterio de selección y documentar hallazgos H019+.

- [x] T032 [US4] Análisis de resultados **por estrategia** (agrupado por familia solo para exploración): balance en tiempo (M-7), factibilidad (M-8), costo vial (M-9), compactación (M-10); reporta si Sweep/Nearest Neighbor pierden mientras Clarke-Wright gana (decisión por estrategia, no por familia)

- [x] T033 [US4] Aplicar el criterio de selección pre-registrado: mejora media sobre el mejor baseline ≥ umbral práctico + consistencia en ≥70% de instancias; veredicto mecánico (CA-12)

- [x] T034 Contraste interno de familia B: Clarke-Wright (red vial durante construcción) vs Sweep/Nearest Neighbor (geométricos) — evidencia directa de la cláusula "red vial" de HYP-010-01

- [x] T035 Robustez del presupuesto diario (S3): variar presupuesto y medir sensibilidad de factibilidad (M-8); evaluar PI-005 (densidad alta cerca de bodega) en instancias concentradas

- [x] T036 Documentar hallazgos H019+ en `research/hallazgos.md` con evidencia de HYP-010-01 (prueba/refutación) y actualizar `research/preguntas-investigacion.md` (cerrar PI-019 o derivar PIs nuevas)

**Checkpoint**: conclusión sobre HYP-010-01 con datos; criterio de selección aplicado; hallazgos H019+ registrados.

---

## Phase 10: Evidencia y cierre (H8)

**Purpose**: Cerrar la spec con evidencia formal y definir SPEC-011.

- [x] T037 Ejecutar checklist `checklists/requirements.md` (todas las CAs verificadas, incl. CA-11 y CA-12)

- [x] T038 Actualizar `research/evidence-matrix.md` (H019+, D020/D021 aplicadas, PI-019 cerrada)

- [x] T039 Registrar decisiones nuevas: distancia vial vs geodésica (CA-10), presupuesto diario, protocolo de calibración, secuenciador neutro, estrategia (o familia) seleccionada

- [x] T040 Redactar documento técnico comparativo (base del whitepaper, Programa B), definir y proponer SPEC-011 (orden intra-ruta sobre la estrategia seleccionada) y actualizar AGENTS.md

**Checkpoint**: SPEC-010 cerrada con evidencia completa y SPEC-011 definida.

---

## Notas de implementación

- **Determinismo**: toda estrategia recibe una seed explícita y debe ser determinista (D002). Verificar con corridas repetidas.
- **Comparabilidad (D018)**: mismo secuenciador neutro, protocolo de calibración común, misma base vial para todas las estrategias.
- **Selección pre-registrada**: el umbral y el porcentaje de consistencia se fijan en H4 y se aplican mecánicamente; prohibido re-ajustarlos tras ver resultados (CA-12).
- **No reimplementar**: M1–M6 desde `MetricsCalculatorService`; vial desde `DistanceService`.
- **Extensibilidad**: DBSCAN/HDBSCAN quedan fuera de esta comparación (spec.md §5) pero pueden registrarse después sin tocar runner/evaluador (SPEC-010B).
- **Backward compatibility**: el pipeline experimental no modifica evaluaciones ni visualización existentes (RNF-7).
