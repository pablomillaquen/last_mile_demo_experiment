# Plan — SPEC-011: Ordenamiento intra-ruta (VRP) sobre la estrategia elegida

**Estado**: En planificación (2026-08-02)
**Hereda de**: SPEC-010 (harness, benchmark, evidencia H018–H020, decisiones D020–D027)
**Documentos de planificación**: [spec.md](spec.md), [research.md](research.md) (diseño experimental pre-registrado), [tasks.md](tasks.md) (hitos H0–H4), [checklists/requirements.md](checklists/requirements.md) (gates), [quickstart.md](quickstart.md) (validación).

## Technical Context

- Harness experimental existente: `AssignmentStrategy` + `AssignmentRunner` + `NeutralTourSequencer` + `AssignmentEvaluator` (M-1..M-12) + `ComparisonReporter`.
- Benchmark congelado: 10 instancias de comparación (seeds 101–110) + 3 de calibración (201–203), Valparaíso, flota 4, capacidad = paquetes. Preservado en `backend/artifacts/benchmark/benchmark.json` + SHA-256 (D024).
- Estrategia elegida para continuar la investigación por evidencia descriptiva (H020): **B3-NearestNeighbor** (mejor M-9 = 568.45 km, M-8 = 0.925). **No es una validación definitiva**: el posible acoplamiento estrategia–secuenciador queda registrado como KD-002 y limita la validez interna de este experimento a esa asignación.
- `NeutralTourSequencer` aplica nearest-neighbor desde el depósito a toda asignación; su suboptimalidad es uniforme (S1) y domina el trade-off M-7 observado. Pasa a denominarse formalmente **BL-S (Baseline Sequencer)**.
- Decisiones heredadas: D020–D027, incluyendo **D022a** (M-10 = medoid, reutilizada sin volver a decidirse).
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

- [x] `baseline:verify` → 13 instancias idénticas (benchmark congelado intacto).
- [x] 70 corridas viales persistidas (7 estrategias × 10 instancias) en `assignment_runs`.
- [x] Suite de tests en verde (12 tests / 177 assertions).
- [x] Asignación B3-NearestNeighbor extraíble desde `assignment_runs` (strategy = B3-NearestNeighbor).

## Hitotes

- **H0 — Estado heredado**: verificar benchmark, corridas y suite; extraer asignaciones B3.
- **H1 — Contrato de secuenciador optimizado**: extender el contrato para permitir secuenciadores que optimicen (2-opt local, Or-opt) manteniendo el mismo runner/evaluador; aplicar al menos un método base (2-opt).
- **H2 — Comparación completa**: métodos de ordenamiento × 10 instancias de comparación sobre la asignación B3; reporte comparativo contra **BL-S** (secuenciador neutro) con media/mediana/desviación y anclas.
- **H3 — Análisis y evidencia**: hallazgos H021+, decisiones (método seleccionado, criterio pre-registrado), cierre de la derivación de PI-019, actualización de evidence-matrix, y **evaluación del estado de cada KD (KD-001–KD-004) contra los resultados**: comprobado / refutado / no analizado + motivo.
- **H4 — Cierre**: checklist, documento técnico (con **sección de seguimiento de KD**), definición de integración (SPEC-009/UI), actualización de AGENTS.md, actualización del roadmap experimental y registro de los KD abiertos.

## Seguimiento de Knowledge Debt (KD)

Registro del estado de cada KD al cierre de H3/H4. Regla: solo se marca un KD como **comprobado** o **refutado** si la evidencia de este spec lo demuestra; en caso contrario se marca **no analizado** indicando el motivo. El estado se consigna en el documento técnico y en `evidence-matrix.md`.

| KD | Estado esperado | Decisión de cierre (se completa en H3/H4) | Evidencia esperada | Próxima evidencia esperada |
|----|-----------------|-------------------------------------------|--------------------|----------------------------|
| KD-001 | Comprobar / reducir | ¿El ordenamiento mejora M-7 sin degradar M-9/M-8? | H021+, reporte ordenamiento | Función objetivo multi-criterio / SPEC posterior |
| KD-002 | Reducir (no eliminar) | ¿El ranking B3 cambia al variar el secuenciador? Factorial queda como SPEC condicional | H021+, technical-report §análisis | Experimento factorial asignación × secuenciador |
| KD-003 | No analizado | Motivo: requiere datos reales, fuera de alcance | — | Datos reales de operación (S4 / BL-O) |
| KD-004 | No analizado | Motivo: requiere otro grafo OSRM, fuera de alcance | — | Segundo dominio / otro grafo OSRM |

## Estrategia de implementación

1. Reutilizar el harness (no tocar runner/evaluador; solo registrar secuenciadores).
2. Baselines primero: **BL-S** (secuenciador neutro de SPEC-010) es el baseline de comparación.
3. 2-opt primero (simple, determinista, bien entendido) → luego variantes si el presupuesto lo permite.
4. Determinismo desde el día 1: seed explícita, operaciones sin aleatoriedad no controlada.
5. Evidencia al final de cada hito.
6. Registrar el estado de los KD contra los resultados en cada hito de análisis (H3/H4).

## Validación

### Técnica
- Determinismo: dos ejecuciones → salidas byte-idénticas.
- Consistencia: el ordenamiento nunca empeora M-9 sobre el neutro (invariante de costo si 2-opt es correcto).

### Funcional
- Corrida end-to-end: asignación B3 → 2-opt → reporte con anclas neutro.
- Inspección visual de la secuencia optimizada en la visualización SPEC-009.

### Estadística
- Mejora media y consistencia ≥70% sobre el baseline **BL-S** (criterio pre-registrado).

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
- **Sección de seguimiento de KD** en el documento técnico: estado de cada KD-001–KD-004 (comprobado / refutado / no analizado + motivo) y actualización en evidence-matrix.
- Actualización de evidence-matrix.
- Documento técnico de cierre.
- **Resultados observables mediante SPEC-012** (D028): el cierre (H4) no se completa hasta que los resultados del experimento sean inspeccionables desde el frontend.

## Referencias

- SPEC-010: spec.md, plan.md, technical-report.md, tasks.md, research.md, checklists/requirements.md.
- SPEC-012: observabilidad experimental (D028) — condición de cierre para H4.
- research/hallazgos.md (H018–H020), research/decisiones.md (D020–D028), research/evidence-matrix.md, research/knowledge-debt.md (KD-001–KD-004).
- SPEC-009 (visualización de secuencia intra-ruta).
