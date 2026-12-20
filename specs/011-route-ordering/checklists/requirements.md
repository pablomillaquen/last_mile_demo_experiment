# Specification Quality Checklist: Ordenamiento intra-ruta (VRP) sobre la estrategia elegida

**Purpose**: Validate specification completeness and quality before proceeding to planning
**Created**: 2026-08-02
**Feature**: [spec.md](../spec.md)

## Content Quality

- [x] No implementation details (languages, frameworks, APIs) leaked into spec.md
- [x] Focused on user value and business needs (reducir costo vial y balancear tiempo optimizando el orden intra-ruta)
- [x] Written for non-technical stakeholders
- [x] All mandatory sections completed (contexto, hipótesis con VI/controladas, objetivo, alcance, exclusiones, métricas, CA, regla de evolución, preguntas heredadas)
- [x] Criterio de selección pre-registrado y seguimiento de KD definidos

## Requirement Completeness

- [x] No [NEEDS CLARIFICATION] markers remain
- [x] Requirements are testable and unambiguous (CA-1..CA-6 with explicit acceptance criteria)
- [x] Success criteria are measurable (M-7, M-8, M-9, M-10, M-11)
- [x] Success criteria are technology-agnostic (no implementation details in spec.md)
- [x] All acceptance scenarios are defined (CA-1..CA-6)
- [x] Edge cases are identified (KD-003/KD-004 fuera de alcance → "no analizado" con motivo; rutas largas → iteraciones acotadas)
- [x] Scope is clearly bounded (asignación fija B3; solo se cambia el secuenciador; integración productiva excluida)
- [x] Dependencies and assumptions identified (harness SPEC-010, benchmark congelado, `NeutralTourSequencer`→BL-S)

## Feature Readiness

- [x] All functional requirements have clear acceptance criteria (CA-1..CA-6)
- [x] Feature meets measurable outcomes defined in Success Criteria
- [x] No implementation details leak into specification
- [x] Relación con D016 (multi-instancia), D018 (comparación justa), D022a (M-10 medoid) y D024 (benchmark congelado) documentada

## Notes

- SPEC-011 es un experimento formal (D018). HYP-011-01 se prueba o refuta con el benchmark.
- La asignación **no cambia**: se reutiliza la de B3-NearestNeighbor del grid vial de SPEC-010
  (elección por desempeño descriptivo, NO validación definitiva — KD-002).
- El baseline de comparación es **BL-S** (el secuenciador neutro de SPEC-010, renombrado).
- El benchmark queda **congelado** (D024); `baseline:verify` debe permanecer idéntico.
- **KD tracking**: el reporte de cierre debe registrar el estado de cada KD-001–004
  (comprobado / refutado / reducido / no analizado + motivo) — CA-6.
- El criterio de selección (umbral + consistencia) se fija y congela antes de la corrida
  (patrón CA-11/CA-12) y se aplica mecánicamente a nivel método.

## Experimental Integrity

- [x] CHK001 ¿La sección de diseño experimental declara explícitamente la variable independiente (el secuenciador), las dependientes (M-7..M-11) y las controladas (benchmark, asignación, matriz vial, flota, capacidad, dominio)? [Completeness, Spec §2]
- [x] CHK002 ¿HYP-011-01 es falsable: define H1 y H0 en términos de las métricas operacionales (M-7 balance, M-8 factibilidad, M-9 costo vial) que las prueban? [Measurability, Spec §2]
- [x] CHK003 ¿El criterio de selección pre-registrado exige un umbral práctico y un porcentaje de consistencia explícitos, fijados y congelados antes de la ejecución, sin que el checklist fije los valores numéricos? [Clarity, Spec §Criterio, Research §5]
- [x] CHK004 ¿La elección de B3 como asignación se presenta como elección por desempeño descriptivo (NO como "la mejor estrategia") y se declara la amenaza de validez interna correspondiente (KD-002)? [Clarity, Spec §Estado heredado/§5.1]
- [x] CHK005 ¿El baseline BL-S (secuenciador neutro) está nombrado formalmente y es consistente entre spec.md, plan.md, research.md y tasks.md? [Consistency, Spec §6, Plan, Research §5]
- [x] CHK006 ¿La regla de evolución declara que el siguiente paso tras mejoras no es producción sino decidir el experimento factorial asignación × secuenciador (KD-002 etapa 2)? [Coverage, Spec §5.2]
- [x] CHK007 ¿Las amenazas a la validez (interna, externa, constructo, conclusión) tienen mitigaciones concretas ligadas al diseño (solo B3, 10 instancias, 2-opt local, costo del tour)? [Completeness, Research §6]
- [x] CHK008 ¿KD-003 y KD-004 se declaran "no analizados" con motivo (datos reales / otro dominio) en lugar de forzar una respuesta fuera de alcance? [Coverage, Spec §9, Plan §Seguimiento]
- [x] CHK009 ¿Se define qué sucede si ningún método supera el umbral práctico (documentar H0 y registrar el estado de los KD en consecuencia)? [Coverage, Spec §Criterio/Plan H3]

## Benchmark & Determinism

- [x] CHK010 ¿El benchmark congelado se mantiene intacto (D024): `baseline:verify` idéntico y sin modificación del artefacto? [Consistency, Spec §CA-2, Plan H0]
- [x] CHK011 ¿La asignación B3 se extrae de `assignment_runs` del grid vial de SPEC-010 (persistida), no se re-genera? [Consistency, Plan §Estado heredado]
- [x] CHK012 ¿El determinismo (D002) está garantizado en todos los eslabones: asignación congelada, métodos 2-opt/Or-opt (sin aleatoriedad no controlada), runner, con verificación de corridas repetidas (CA-4)? [Measurability, Spec §CA-4, Plan §Validación]
- [x] CHK013 ¿El contrato del secuenciador se extiende como plugin (mismo contrato) sin tocar runner/evaluador (CA-1)? [Clarity, Spec §CA-1]

## Traceability RF↔CA↔Métricas

- [x] CHK014 ¿Cada CA tiene un mecanismo de verificación (CA-1 contrato plugin, CA-2 baseline:verify, CA-3 grid 10 instancias, CA-4 determinismo, CA-5 reporte con anclas + criterio mecánico, CA-6 seguimiento de KD)? [Traceability, Spec §7]
- [x] CHK015 ¿Cada métrica (M-7, M-8, M-9, M-10, M-11) tiene definido el origen de cálculo (reutilizadas del evaluador SPEC-010, sin reimplementar)? [Traceability, Spec §6]
- [x] CHK016 ¿Las decisiones vinculadas (D016, D018, D021, D022a, D024) y los KD (KD-001–004) se referencian en spec/plan/research con coherencia de significado? [Consistency, Spec §Estado heredado/§9, Research §2/§3]

## Metrics Measurability

- [x] CHK017 ¿M-7, M-8, M-9 conservan su definición operativa de SPEC-010 (CV de duración, fracción dentro de presupuesto, costo del tour) y se miden sobre el tour del método aplicado? [Clarity, Spec §6]
- [x] CHK018 ¿M-11 (tiempo de cómputo del ordenador) define unidad y sobre qué corrida se mide, considerando rutas de hasta 125 paquetes? [Measurability, Research §5/§6]
- [x] CHK019 ¿El reporte comparativo especifica las métricas de tendencia central por método y las anclas BL-S, con aplicación mecánica del criterio (CA-5)? [Completeness, Spec §CA-5]

## Dependencies & Assumptions

- [x] CHK020 ¿Las dependencias del harness de SPEC-010 (runner, evaluador, DistanceMatrix, matrices viales cacheadas, `assignment_runs`) están documentadas y no se asumen disponibles sin verificación? [Assumption, Plan §Technical Context]
- [x] CHK021 ¿Backward compatibility se declara con verificación (evaluaciones históricas intactas, benchmark intacto, pipeline experimental aparte)? [Completeness, Plan §Compatibilidad]

## Evidencia Científica (producto)

- [x] CHK022 ¿Cada decisión experimental produce al menos un artefacto de evidencia (hallazgos H021+, decisiones, actualización de evidence-matrix, actualización del estado de KD-001–004) de modo que la SPEC no quede verificada solo como software sino como investigación (prueba/refutación de HYP-011-01)? [Completeness, Spec §Regla de Evolución, Plan H3/H4]

## Observabilidad Experimental (D028)

- [x] CHK023 ¿La observabilidad D028 está incorporada a las tareas ejecutables y al cierre: T029 (reporte de SPEC-011 consumible por `/api/experimental/reports` sin romper SPEC-010), T030 (verificación visual en frontend como condición obligatoria de H4) y CA-7 (resultados inspeccionables por el investigador con contexto)? [Traceability, Spec §7 CA-7, Plan §Entregables, Tasks T029/T030]
