# Specification Quality Checklist: Evaluación experimental de estrategias de asignación automática

**Purpose**: Validate specification completeness and quality before proceeding to planning
**Created**: 2026-08-01
**Feature**: [spec.md](../spec.md)

## Content Quality

- [ ] No implementation details (languages, frameworks, APIs) leaked into spec.md
- [ ] Focused on user value and business needs (automatizar la asignación de paquetes a rutas)
- [ ] Written for non-technical stakeholders
- [ ] All mandatory sections completed (contexto, hipótesis, objetivo, alcance, exclusiones, HUs, RF, RNF, métricas, CA, restricciones, regla de evolución, supuestos)
- [ ] Calibración de parámetros y criterio de selección pre-registrado definidos

## Requirement Completeness

- [ ] No [NEEDS CLARIFICATION] markers remain
- [ ] Requirements are testable and unambiguous (RF1–RF9 with explicit acceptance criteria)
- [ ] Success criteria are measurable (M1–M11, CA1–CA12)
- [ ] Success criteria are technology-agnostic (no implementation details in spec.md)
- [ ] All acceptance scenarios are defined (CA1–CA12)
- [ ] Edge cases are identified (fallback geodésico, instancias de prueba, secuenciador neutro fijo, H0)
- [ ] Scope is clearly bounded (A1–A2 + B1–B3; DBSCAN/HDBSCAN excluidos con justificación; orden intra-ruta → SPEC-011)
- [ ] Dependencies and assumptions identified (MetricsCalculatorService, DistanceService, presupuesto diario)

## Feature Readiness

- [ ] All functional requirements have clear acceptance criteria (CA1–CA12)
- [ ] User scenarios cover primary flows (HU1–HU6)
- [ ] Feature meets measurable outcomes defined in Success Criteria
- [ ] No implementation details leak into specification
- [ ] Relación con D016 (multi-instancia), D018 (comparación justa) y D020 (tres baselines) documentada

## Notes

- SPEC-010 es un experimento formal (D018). HYP-010-01 se prueba o refuta con el benchmark.
- La primera comparación usa 7 estrategias (2 baselines + 2 particionado + 3 construcción).
  DBSCAN/HDBSCAN se excluyen por razón metodológica (K≠flota, evidencia circular en sintéticos).
- El benchmark queda **congelado** en spec.md §4 (10 instancias de comparación + 3 de calibración
  excluidas); capacidad = paquetes, flota = 4.
- Diseño experimental explícito (VI/DV/controladas) y amenazas a la validez declaradas en spec.md.
- El baseline operacional (BL-O) no es medible en esta spec (S4); se documenta como objetivo de negocio.
- Parámetros se calibran con protocolo común pre-registrado (CA-11); la selección se aplica a nivel
  estrategia con criterio pre-registrado (CA-12) para evitar sesgo post-hoc.
- El checklist editorial PUB-001 (D014) se aplicará a los artefactos técnicos derivados.
- La validación es estadística (agregados sobre 10 instancias) + funcional (runner determinista).

## Experimental Integrity

- [ ] CHK001 ¿La sección de diseño experimental declara explícitamente la variable independiente (estrategia), las dependientes (M-7..M-11 + M-1..M-6) y las controladas (depósito, benchmark, matriz vial, secuenciador, flota, capacidad, calibración)? [Completeness, Spec §Diseño experimental]
- [ ] CHK002 ¿HYP-010-01 es falsable: define H1 y H0 en términos de las métricas operacionales (M-7 balance, M-8 factibilidad, M-9 costo vial) que las prueban? [Measurability, Spec §2]
- [ ] CHK003 ¿El criterio de selección pre-registrado exige un umbral práctico y un porcentaje de consistencia **explícitos, fijados y congelados antes de la ejecución** (H4), y queda prohibido re-ajustarlos post-hoc, sin que el checklist fije los valores numéricos (pueden decidirse en calibración)? [Clarity, Spec §Criterio de Selección, Plan H4]
- [ ] CHK004 ¿El protocolo de calibración define explícitamente que la búsqueda de parámetros usa las 3 instancias de calibración excluidas y NUNCA las 10 de comparación, con congelamiento pre-registrado? [Completeness, Spec §Calibración, Plan H4]
- [ ] CHK005 ¿El protocolo de calibración especifica el método de búsqueda común, la métrica de ajuste común y los parámetros por defecto documentados por cada estrategia? [Clarity, Spec §Calibración, Plan H4, Tasks T019]
- [ ] CHK006 ¿La distinción nivel-hipótesis (por familia) vs nivel-decisión (por estrategia) está documentada y se mantiene consistente entre spec.md §2, plan.md H7 y tasks.md T032–T033? [Consistency, Spec §2, Plan H7, Tasks T032/T033]
- [ ] CHK007 ¿Las amenazas a la validez (interna, externa, constructo, conclusión) tienen mitigaciones concretas ligadas al diseño (sintético, solo Valparaíso, secuenciador neutro, benchmark 10)? [Completeness, Spec §Amenazas]
- [ ] CHK008 ¿El fallback geodésico (RF-7) define su activación, la penalización TDI documentada y el registro de la decisión vial vs geodésica (CA-10) como evidencia? [Coverage, Spec §RF-7/CA-10, Plan H3]
- [ ] CHK009 ¿Se define qué sucede si ninguna estrategia supera el umbral práctico (documentar H0 y decidir en evidencia qué continúa a SPEC-011)? [Coverage, Spec §Criterio de Selección]

## Benchmark & Determinism

- [ ] CHK010 ¿El benchmark congelado en spec.md §4 coincide exactamente con el definido en plan.md H0 y tasks.md T003 (mismas instancias, seeds, depósito), de modo que el checklist no repite la composición y se mantiene vigente ante cambios de la SPEC? [Consistency, Spec §4, Plan H0, Tasks T003]
- [ ] CHK011 ¿La definición de capacidad (número de paquetes, no peso/volumen) y flota (4 vehículos, límite `ceil(N/4)`) es consistente entre spec.md §4 y el plan? [Consistency, Spec §4, Plan H0]
- [ ] CHK012 ¿La exclusión de DBSCAN/HDBSCAN tiene justificación metodológica explícita (K≠flota, evidencia circular en sintéticos) y no solo de costo, con vía de futura extensión sin romper el harness? [Clarity, Spec §5]
- [ ] CHK013 ¿El determinismo (D002) está garantizado en todos los eslabones: generador de instancias, estrategias (seed explícita), secuenciador y runner, con verificación de corridas repetidas (CA-7)? [Measurability, Spec §RNF-1/CA-7, Plan T005/T023/T027/T029]
- [ ] CHK014 ¿El orden intra-ruta está acotado a un secuenciador neutro fijo e idéntico a todas las estrategias, sin dejar ambigüedad sobre su suboptimalidad uniforme (S1)? [Clarity, Spec §RF-4/S1, Plan T008]
- [ ] CHK015 ¿El límite de escala definido por la SPEC (RNF-2/PI-015) y el costo vial acotado por batch/caché (RNF-3/PI-012) tienen criterios verificables y medibles, sin fijar el número en el checklist? [Measurability, Spec §RNF-2/RNF-3]

## Traceability RF↔CA↔HU↔Métricas

- [ ] CHK016 ¿Cada RF (RF-1..RF-9) tiene al menos un CA que lo verifica (RF-1/2→CA-1, RF-3→CA-2, RF-4→CA-5, RF-5→CA-3, RF-6→CA-4, RF-7→CA-6, RF-8→CA-8, RF-9→CA-7) sin CAs huérfanos ni RFs sin validación? [Traceability, Spec §RF/CA]
- [ ] CHK017 ¿Cada HU (HU-1..HU-6) se traza a los RFs que la satisfacen (HU-1→RF-2, HU-2→RF-3, HU-3→RF-5, HU-4→RF-8, HU-5→RF-2, HU-6→RF-5)? [Traceability, Spec §HU/RF]
- [ ] CHK018 ¿Cada métrica M-1..M-11 tiene definido el origen de cálculo (M-1..M-6 reutilizadas de SPEC-003; M-7..M-11 nuevas con definición operativa)? [Traceability, Spec §9]
- [ ] CHK019 ¿Los criterios CA-11 y CA-12 tienen definido el mecanismo de verificación (registro de calibración + aplicación mecánica del criterio) y no dependen de interpretación post-hoc? [Measurability, Spec §CA-11/CA-12, Plan H4]
- [ ] CHK020 ¿Las decisiones vinculadas (D002, D016, D018, D020, D021, PI-019) se referencian en spec/plan con coherencia de significado (n=1 prohibido, condiciones idénticas, tres baselines, dominio Valparaíso)? [Consistency, Spec §Restricciones, Plan §Estado heredado]

## Metrics Measurability

- [ ] CHK021 ¿M-7 (balance en tiempo) define explícitamente su cálculo (coef. de variación) y el presupuesto diario configurable como parámetro, no un umbral único? [Clarity, Spec §9/S3]
- [ ] CHK022 ¿M-8 (factibilidad) define la proporción de rutas dentro de presupuesto y aclara que se reporta por rango de presupuesto? [Clarity, Spec §9/S3]
- [ ] CHK023 ¿M-9 (costo vial del tour) aclara que es el tour con el secuenciador neutro y no el costo mínimo TSP posible? [Measurability, Spec §9/S1]
- [x] CHK024 ¿M-10 (compacidad) define con precisión matemática la referencia intra-cluster sobre la red vial — p. ej. medoid, nodo representativo, centroide geográfico proyectado o punto minimizador de distancia vial— sin usar el término ambiguo "centroide vial", quedando la elección registrada como decisión formal (D022) antes de H4, de modo que otro investigador pueda implementarlo sin ambigüedad? [Clarity, Spec §9, D022] → **D022a**: medoid (media ponderada de distancia intra-cluster al medoid de ruta, sobre la matriz activa)
- [ ] CHK025 ¿M-11 (tiempo de cómputo) define en qué unidad y sobre qué corrida se mide, y su rol en PI-012? [Measurability, Spec §9/PI-012]
- [ ] CHK026 ¿El reporte comparativo (RF-8) especifica las métricas de tendencia central (media, mediana, desviación) por estrategia y las anclas BL-T/BL-C? [Completeness, Spec §RF-8/CA-8]

## Dependencies & Assumptions

- [ ] CHK027 ¿Las dependencias externas (OSRM `table` batch, servicios existentes MetricsCalculatorService/DistanceService) están documentadas y no se asumen disponibles sin verificación? [Assumption, Plan §Dependencias]
- [ ] CHK028 ¿Los supuestos S1–S5 están enunciados con su impacto en la interpretación (S1 suboptimalidad uniforme, S4 BL-O no medible) y no hay supuestos implícitos sin documentar? [Assumption, Spec §Supuestos]
- [ ] CHK029 ¿Backward compatibility (RNF-7) se declara con verificación (evaluaciones históricas intactas, pipeline experimental aparte)? [Completeness, Spec §RNF-7, Plan §Compatibilidad]

## Evidencia Científica (producto)

- [ ] CHK030 ¿Cada decisión experimental produce al menos un artefacto de evidencia (hallazgo, decisión, actualización de evidence-matrix o contribución), de modo que la SPEC no quede verificada solo como software sino como investigación (prueba/refutación de HYP-010-01, decisiones D-nuevas, hallazgos H019+)? [Completeness, Spec §Regla de Evolución, Plan H7/H8]
