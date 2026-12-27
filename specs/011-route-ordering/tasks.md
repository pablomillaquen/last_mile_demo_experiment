---
description: "Task list for SPEC-011: Ordenamiento intra-ruta (VRP) sobre la estrategia elegida"
---

# Tasks: SPEC-011 — Ordenamiento intra-ruta (VRP)

**Input**: Design documents from `specs/011-route-ordering/`

**Prerequisites**: plan.md, spec.md, research.md, harness de SPEC-010 (runner, evaluador, benchmark congelado)

**Tests**: Comandos artisan deterministas + consistencia de métricas vs SPEC-010 (CA1–CA6 en spec.md).

**Organization**: Tasks grouped by hito (H0–H4) del plan, cada hito es un incremento validable independientemente.

---

## Phase 0: Estado heredado (H0)

**Purpose**: Verificar el benchmark congelado y la asignación B3 persistida antes de cualquier cambio.

**⚠️ CRITICAL**: Sin esta verificación no hay comparación válida (D016, D018, D024).

- [x] T001 Verificar benchmark congelado intacto: `baseline:verify` → 13 instancias idénticas (CA-2)
- [x] T002 Verificar 70 corridas viales persistidas (7 estrategias × 10 instancias) en `assignment_runs`
- [x] T003 Verificar suite en verde (12 tests / 177 assertions)
- [x] T004 Extraer asignaciones B3-NearestNeighbor desde `assignment_runs` (strategy = B3-NearestNeighbor) para las 10 instancias de comparación; persistirlas como artefacto congelado de entrada (si no están disponibles, regenerar con el runner y verificar determinismo). **Ejecutado con `experimental:freeze-assignments` → `backend/artifacts/assignments/b3_nearest_neighbor_vial.json` (+ `.sha256`); ver [h0-report.md](h0-report.md)**

**Checkpoint**: benchmark intacto, suite verde, asignación B3 congelada y disponible para los métodos.

---

## Phase 1: Contrato de secuenciador optimizado (H1)

**Purpose**: Extender el contrato del secuenciador para permitir métodos que optimicen (2-opt, 2-opt*, Or-opt) manteniendo el mismo runner/evaluador.

**⚠️ CRITICAL**: El contrato fija la comparabilidad (D018, CA-1); runner/evaluador no se tocan.

- [x] T005 Crear `Contracts/TourSequencer.php` — interfaz con `sequence(Instance, DistanceMatrix, Assignment): array` (misma firma que `NeutralTourSequencer::sequence`) [CA-1]
- [x] T006 Refactorizar `NeutralTourSequencer` para implementar la interfaz (BL-S); el runner/evaluador dependen de la interfaz, no de la clase concreta [CA-1, RNF-7]
- [x] T007 Crear `Optimized/TwoOptSequencer.php` — 2-opt local determinista (mejora por intercambio 2-opt), iteraciones acotadas, seed explícita
- [x] T008 Crear `Optimized/OrOptSequencer.php` — Or-opt determinista (reubicación de segmentos cortos), iteraciones acotadas
- [x] T009 Registrar los secuenciadores en un registry (similar a `StrategyRegistry`) con metadata: nombre, método, parámetros, determinismo [CA-1]
- [x] T010 Configurar el secuenciador activo en `config/experimental.php` (default = BL-S; seleccionable por corrida) sin cambiar runner/evaluador
- [x] T011 Verificar determinismo: dos ejecuciones de cada método → tours byte-idénticos (CA-4) — `TourSequencerTest`
- [x] T012 Verificar invariante de costo: 2-opt/Or-opt nunca empeoran M-9 sobre BL-S en una instancia de prueba (si el método es correcto) — `TourSequencerTest` (10 instancias congeladas)

**Checkpoint**: runner/evaluador usan la interfaz; BL-S, 2-opt y Or-opt registrados y deterministas; invariante de costo verificado.

---

## Phase 2: Comparación completa (H2)

**Purpose**: Métodos de ordenamiento × 10 instancias de comparación sobre la asignación B3; reporte comparativo contra BL-S.

**⚠️ CRITICAL**: La corrida usa la asignación B3 congelada (H0) y el benchmark intacto (D024).

- [x] T013 Comando `experimental:sequence` (o extensión del report) — ejecuta cada método × 10 instancias sobre la asignación B3 y persiste corridas con metadata `sequencer` [CA-3] — `experimental:sequence --mode=vial` (30 corridas en `sequencing_runs`)
- [x] T014 Verificar determinismo de corrida completa: dos ejecuciones → resultados idénticos [CA-4] — `experimental:sequence --verify-determinism` (30 corridas × 2; M-11 excluido)
- [x] T015 Extender `ComparisonReporter` (o crear variante) — agregados (media/mediana/desviación) por método, anclas BL-S, aplicación del criterio pre-registrado (`experimental.sequencer_selection`), diagnóstico de búsqueda por ruta/método (`termination`, `passes`, `evaluations`) y metadata del secuenciador [CA-5, CA-7] — `SequencingReporter`
- [x] T016 Generar reporte completo y persistir artefactos (json/csv) en `storage/app/experimental/` versionados, incluyendo el diagnóstico de búsqueda y compatible con la API de SPEC-012 (T029; D028) [CA-5, CA-7] — `reports/sequencing_vial_20261227_010133.json`
- [x] T029 Asegurar que el reporte comparativo de SPEC-011 sea consumible por la API de SPEC-012 (`/api/experimental/reports`): schema compatible o extensión del contrato de observabilidad sin romper los reportes de SPEC-010 [CA-7, D028] — verificado (13 reportes; detalle nuevo 200; SPEC-010 intacto)

**Checkpoint**: grid completo (métodos × 10 instancias) ejecutado y reporte comparativo con anclas BL-S generado.

---

## Phase 3: Análisis y evidencia (H3)

**Purpose**: Probar/refutar HYP-011-01, aplicar el criterio de selección y registrar hallazgos H021+.

- [x] T017 Aplicar el criterio de selección pre-registrado: mejora media sobre BL-S ≥ umbral práctico en M-9 y/o M-7 + consistencia ≥70%; veredicto mecánico [CA-5] — `h0_documented` (ningún método califica); H021
- [x] T018 Analizar efecto sobre M-7 (¿el ordenamiento reduce el desbalance?) y sobre M-8 (¿la factibilidad se mantiene?) — evidencia directa para KD-001 — ver `h3-report.md` §2
- [x] T019 Evaluar el estado de cada KD contra los resultados: KD-001 (¿mejora M-7 sin degradar M-9/M-8? → comprobado/reducido/refutado), KD-002 (¿se reduce? → reducido; factorial queda como etapa condicional), KD-003 y KD-004 (no analizados — motivo: datos reales / otro dominio) [CA-6] — KD-001 y KD-002 → Reduced; KD-003/KD-004 no analizados
- [x] T020 Documentar hallazgos H021+ en `research/hallazgos.md` con prueba/refutación de HYP-011-01 — H021, H022
- [x] T021 Registrar decisiones nuevas en `research/decisiones.md` (método seleccionado, criterio pre-registrado, alcance, secuenciador) — D030
- [x] T022 Actualizar `research/evidence-matrix.md` (hallazgos, decisiones, estado de KD-001–004) — actualizado
- [x] T023 Registrar M-11 (tiempo de cómputo del ordenador) para decidir la viabilidad operacional del método — M-11 en `h2-report.md`/`h3-report.md` (2-opt 0.0146 s; Or-opt 0.0468 s; BL-S 0.0024 s)

**Checkpoint**: conclusión sobre HYP-011-01 con datos; criterio aplicado mecánicamente; KD-001–004 con estado registrado.

---

## Phase 4: Evidencia y cierre (H4)

**Purpose**: Cerrar la spec con evidencia formal y definir el roadmap.

- [x] T024 Ejecutar checklist `checklists/requirements.md` (todas las CAs verificadas) — 7/7 CAs verificadas
- [x] T025 Redactar documento técnico con **sección de seguimiento de KD** (estado de KD-001–004: comprobado/refutado/reducido/no analizado + motivo) [CA-6] — `technical-report.md`
- [x] T026 Definir la siguiente investigación: según los resultados, decidir entre integración productiva (tras validación) y experimento factorial asignación × secuenciador (KD-002 etapa 2) [Regla de evolución, spec.md §5.2] — no integración productiva; factorial condicional no automático; función multi-criterio (KD-001) como siguiente línea
- [x] T027 Actualizar AGENTS.md (contadores: hallazgos, decisiones, estado de KD; active spec siguiente) — SPEC-011 CERRADA; 22 hallazgos, 30 decisiones, KD-001/KD-002 Reduced
- [x] T028 Actualizar el roadmap experimental y el estado de los KD abiertos — `research/roadmap-experimental.md`
- [x] T030 Verificar la observabilidad experimental (D028) de los resultados de SPEC-011: reporte inspeccionable en el frontend (tabla, M-7/M-8/M-9, criterio, veredicto, JSON crudo) mediante SPEC-012. **Condición obligatoria para cerrar H4** [CA-7, D028] — verificado en browser (`h4-report.md` §3)

**Checkpoint**: SPEC-011 cerrada con evidencia completa, KD-001–004 actualizados y siguiente investigación definida.

---

## Notas de implementación

- **Determinismo**: toda heurística recibe seed explícita y debe ser determinista (D002). Verificar con corridas repetidas.
- **Comparabilidad (D018)**: misma asignación B3, mismo benchmark, misma base vial; único cambio = el secuenciador.
- **No reimplementar**: reutilizar runner/evaluador/`DistanceMatrix`/matrices cacheadas de SPEC-010.
- **Backward compatibility**: el pipeline experimental no modifica evaluaciones ni visualización existentes (RNF-7); runner/evaluador dependen de la interfaz (CA-1).
- **KD tracking**: el estado de cada KD se registra en H3/H4 (CA-6); los KD fuera de alcance se marcan "no analizado" con motivo, no se fuerzan respuestas.
- **Criterio pre-registrado**: umbral y consistencia se fijan antes de la corrida y se aplican mecánicamente (CA-5).
