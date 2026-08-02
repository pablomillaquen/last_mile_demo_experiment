# Plan — SPEC-011: Ordenamiento intra-ruta (VRP) sobre la estrategia seleccionada

**Estado**: En planificación (2026-08-02)
**Hereda de**: SPEC-010 (harness, benchmark, evidencia H018–H020, decisiones D020–D027)

## Technical Context

- Harness experimental existente: `AssignmentStrategy` + `AssignmentRunner` + `NeutralTourSequencer` + `AssignmentEvaluator` (M-1..M-12) + `ComparisonReporter`.
- Benchmark congelado: 10 instancias de comparación (seeds 101–110) + 3 de calibración (201–203), Valparaíso, flota 4, capacidad = paquetes. Preservado en `backend/artifacts/benchmark/benchmark.json` + SHA-256 (D024).
- Estrategia seleccionada por evidencia descriptiva (H020): **B3-NearestNeighbor** (mejor M-9 = 568.45 km, M-8 = 0.925).
- `NeutralTourSequencer` aplica nearest-neighbor desde el depósito a toda asignación; su suboptimalidad es uniforme (S1) y domina el trade-off M-7 observado.
- SPEC-009 ya visualiza la secuencia intra-ruta (marcadores numerados, flechas) → el orden optimizado es directamente visualizable.

## Constitution Check

- **I. Evidencia Antes de Solución**: ningún método de ordenamiento se integra a producción sin datos del benchmark.
- **II. Decisiones Medibles**: el método de ordenamiento, el criterio de selección y el alcance quedan registrados como decisiones.
- **III. Complejidad Incremental**: primero se mide el ordenamiento sobre la asignación fija; la integración productiva queda después.
- **IV. Modelado de Escenarios Reales**: costo vial real (OSRM) y tiempo estimado (duraciones viales).
- **V. Optimizaciones Comparables**: mismos métodos × mismas instancias × mismas matrices; único cambio = el secuenciador.
- **VII. Conocimiento Reutilizable**: los métodos son plugins del secuenciador; el harness queda intacto.
- **VIII. Docker First**: todo corre en el entorno existente.

## Estado heredado (verificaciones al iniciar)

- [ ] `baseline:verify` → 13 instancias idénticas (benchmark congelado intacto).
- [ ] 70 corridas viales persistidas (7 estrategias × 10 instancias) en `assignment_runs`.
- [ ] Suite de tests en verde (12 tests / 177 assertions).
- [ ] Asignación B3-NearestNeighbor extraíble desde `assignment_runs` (strategy = B3-NearestNeighbor).

## Hitotes

- **H0 — Estado heredado**: verificar benchmark, corridas y suite; extraer asignaciones B3.
- **H1 — Contrato de secuenciador optimizado**: extender el contrato para permitir secuenciadores que optimicen (2-opt local, Or-opt) manteniendo el mismo runner/evaluador; aplicar al menos un método base (2-opt).
- **H2 — Comparación completa**: métodos de ordenamiento × 10 instancias de comparación sobre la asignación B3; reporte comparativo contra el secuenciador neutro (media/mediana/desviación, anclas).
- **H3 — Análisis y evidencia**: hallazgos H021+, decisiones (método seleccionado, criterio pre-registrado), cierre de la derivación de PI-019, actualización de evidence-matrix.
- **H4 — Cierre**: checklist, documento técnico, definición de integración (SPEC-009/UI), actualización de AGENTS.md, definición de la spec siguiente.

## Estrategia de implementación

1. Reutilizar el harness (no tocar runner/evaluador; solo registrar secuenciadores).
2. Baselines primero: el secuenciador neutro de SPEC-010 es el baseline de comparación.
3. 2-opt primero (simple, determinista, bien entendido) → luego variantes si el presupuesto lo permite.
4. Determinismo desde el día 1: seed explícita, operaciones sin aleatoriedad no controlada.
5. Evidencia al final de cada hito.

## Validación

### Técnica
- Determinismo: dos ejecuciones → salidas byte-idénticas.
- Consistencia: el ordenamiento nunca empeora M-9 sobre el neutro (invariante de costo si 2-opt es correcto).

### Funcional
- Corrida end-to-end: asignación B3 → 2-opt → reporte con anclas neutro.
- Inspección visual de la secuencia optimizada en la visualización SPEC-009.

### Estadística
- Mejora media y consistencia ≥70% sobre el secuenciador neutro (criterio pre-registrado).

### Compatibilidad
- Evaluaciones históricas intactas; benchmark congelado intacto (baseline:verify).

## Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|--------|---------|-----------|
| 2-opt no mejora lo suficiente | Medio | Medir; el trade-off M-7 puede ser estructural (asignación), no del orden |
| Tamaño de rutas (hasta 125 paquetes) hace 2-opt costoso | Medio | Rutas balanceadas ceil(N/4); 2-opt con número de iteraciones acotado |
| El resultado de SPEC-010 podría no ser B3 | Bajo | Decisión en evidencia ya tomada (H020); si se revisa, cambiar la estrategia en config |
| Integración de secuencia (SPEC-009) exige cambios | Medio | La visualización ya consume `route_legs`; solo cambia el orden generado |

## Entregables

### Backend
- Contrato extendido del secuenciador + método(s) de ordenamiento (2-opt, Or-opt).
- Comando `experimental:sequence` (o extensión del report) para el ordenamiento.
- Reporte comparativo neutro vs optimizado.

### Evidencia
- Hallazgos H021+ con prueba/refutación de HYP-011-01.
- Decisiones nuevas (método seleccionado, criterio, alcance).
- Actualización de evidence-matrix.
- Documento técnico de cierre.

## Referencias

- SPEC-010: spec.md, plan.md, technical-report.md, tasks.md, research.md, checklists/requirements.md.
- research/hallazgos.md (H018–H020), research/decisiones.md (D020–D027), research/evidence-matrix.md.
- SPEC-009 (visualización de secuencia intra-ruta).
