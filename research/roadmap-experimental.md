# Roadmap experimental — estado tras SPEC-011

**Actualizado**: 2026-12-26

## Estado del programa experimental

| Fase / SPEC | Estado | Resultado / evidencia |
|---|---|---|
| SPEC-003 — Medición de resultados | Cerrada | Métricas M-1..M-6, evaluaciones |
| SPEC-004 — Reporte experimental | Cerrada | Experimentos/artefactos |
| SPEC-005 — Publicación de investigación | Cerrada | Documento técnico y narrativa |
| SPEC-006 — Integración red vial | Cerrada | OSRM Gran Valparaíso, modo vial |
| SPEC-007 — Visualización red vial | Cerrada | Mapas geodésico/vial |
| SPEC-008 — Visual analytics comparación | Cerrada | Split view, M4 exploratorio |
| SPEC-009 — Interpretación de secuencia | **CERRADA** (2026-12-27) | CA1–CA12 acreditados; H023; T026/T032 desviaciones funcionales aceptadas; T056/T057 trabajo posterior |
| SPEC-010 — Estrategias de asignación | **CERRADA** (2026-08-02) | H020: ninguna estrategia supera CA-12 (H0 documentada); B3 candidato descriptivo |
| SPEC-012 — Observabilidad experimental | **CERRADA** (2026-08-20) | D028: infraestructura de reportes observables (API + frontend) |
| SPEC-011 — Ordenamiento intra-ruta | **CERRADA** (2026-12-26) | H0 documentada: ningún secuenciador supera criterio v2; 2-opt/Or-opt M-9 −4.98% descriptivo; KD-001/KD-002 Reduced |

**Evidencia de cierre SPEC-009**: `specs/009-route-sequence-interpretation/h8-validation.md`, capturas `assets/captures/01–05`, `tasks.md` (T026/T032 desviaciones funcionales aceptadas; T056/T057 entregables posteriores; las cuatro tareas sin marcar).

**Evidencia de cierre SPEC-011**: `specs/011-route-ordering/technical-report.md`,
`h2-report.md`, `h3-report.md`, `h4-report.md`; reporte
`storage/app/experimental/reports/sequencing_vial_20261227_010133.json`.

## Knowledge Debt abierto

| KD | Estado | Pregunta | Próxima evidencia esperada |
|---|---|---|---|
| KD-001 | **Reduced** | ¿Puede eliminarse el trade-off M-7 ↔ M-8/M-9? | Función objetivo multi-criterio / restricción explícita de balance (SPEC posterior) |
| KD-002 | **Reduced** | ¿El ranking de asignaciones cambia al variar el secuenciador? (interacción A×B) | Experimento factorial asignación × secuenciador — **condicional, no automático** |
| KD-003 | **Open** | ¿Los resultados se mantienen con datos reales? | Datos reales de operación (S4 / BL-O) |
| KD-004 | **Open** | ¿Generaliza fuera de Valparaíso? | Segundo dominio / otro grafo OSRM (PI-013/PI-014) |

## Próximas líneas de investigación (sin SPEC activa)

1. **KD-001 — función objetivo multi-criterio / restricción de balance**: explorar si una
   función compuesta o restricción dura de M-7 permite mejorar simultáneamente balance y
   costo (nueva SPEC de investigación; no iniciar optimizaciones sin pre-registro).
2. **KD-002 etapa 2 — factorial asignación × secuenciador**: **no se ejecuta
   automáticamente**. Solo tendría sentido si se decide perseguir la interacción/ranking;
   evidencia actual (efecto ~5% M-9 sobre B3, sin criterio cumplido) no lo justifica por sí
   sola.
3. **KD-003 / KD-004**: validación con datos reales y con otro dominio/grafo OSRM.
4. **Sensibilidad al presupuesto de búsqueda** (Or-opt): pregunta experimental posterior,
   no ajuste post-hoc de SPEC-011.
5. **SPEC-009**: CERRADA (2026-12-27); desviaciones funcionales aceptadas T026 (duración estimada) / T032 (distancia del tramo) y entregables posteriores T056/T057 documentados en `specs/009-route-sequence-interpretation/tasks.md`.

## Reglas heredadas vigentes

- D028: todo experimento/evaluación que produzca evidencia debe ser observable en frontend
  vinculado a artefactos (SPEC-012).
- D024: artefactos experimentales congelados independientes de la BD mutable.
- D029: criterio pre-registrado y congelado antes de ejecutar (no re-ajuste post-hoc).
- D030: HYP-011-01 no confirmada (H0); sin selección; no integración productiva;
  KD-001/KD-002 Reduced; factorial condicional no automático.
