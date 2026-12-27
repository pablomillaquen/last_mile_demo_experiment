# Feature Specification (draft): Ordenamiento intra-ruta (VRP) sobre la estrategia elegida

**Feature Branch**: `011-route-ordering`

**Created**: 2026-08-02

**Status**: CERRADA (2026-12-26) — H0 documentada (ningún secuenciador supera el criterio v2); ver `technical-report.md`

**Documentos de planificación**: [plan.md](plan.md), [research.md](research.md), [tasks.md](tasks.md), [checklists/requirements.md](checklists/requirements.md), [quickstart.md](quickstart.md).

**Estado heredado**: SPEC-010 CERRADA (2026-08-02). HYP-010-01 refutada (H020): ninguna estrategia supera CA-12. B3-NearestNeighbor es la estrategia **elegida para continuar la investigación** por su mejor desempeño descriptivo (mejor M-9 = 568 km y M-8 = 0.925, mejor sensibilidad de presupuesto en el rango 360–720). Esta elección **no constituye una validación definitiva** de B3 como mejor estrategia: el posible acoplamiento estrategia–secuenciador quedó registrado como KD-002. Decisiones heredadas: D020–D027, incluyendo **D022a** (M-10 = compacidad intra-cluster basada en medoid, que este spec reutiliza sin volver a decidirla).

## 1. Contexto

SPEC-010 construyó el harness de asignación y probó la hipótesis HYP-010-01 sobre red vial. La conclusión fue que **ninguna estrategia de asignación supera el criterio pre-registrado** (CA-12) porque todas mejoran costo vial (M-9) y factibilidad (M-8) pero empeoran el balance de tiempo (M-7): el **secuenciador neutro** (nearest-neighbor fijo, S1) no optimiza el recorrido y su suboptimalidad se filtra a M-7.

SPEC-011 ataca la siguiente variable: el **orden intra-ruta**. La asignación (qué paquete va en qué ruta) ya está decidida por la estrategia seleccionada; el problema es **en qué orden se visitan** los paquetes de cada ruta para minimizar el costo operacional (recorrido y tiempo) — el recorrido optimizado era explícitamente el alcance diferido de SPEC-010 (spec.md §5, S1, Regla de Evolución).

## 2. Hipótesis

**HYP-011-01 (borrador)**: manteniendo **fija la asignación de paquetes** de la estrategia elegida (B3-NearestNeighbor por desempeño descriptivo), reemplazar el secuenciador neutro por un método de optimización intra-ruta reduce el costo vial del tour (M-9) y mejora el balance de tiempo (M-7) sin degradar la factibilidad (M-8), en el benchmark congelado de Gran Valparaíso.

- **Variable independiente**: el secuenciador (neutro ↔ método de ordenamiento intra-ruta).
- **Variables controladas**: benchmark congelado, asignación de la estrategia elegida, matriz vial única, flota y capacidad, dominio (Valparaíso).
- **H1**: la mejora media sobre el secuenciador neutro supera un umbral práctico pre-registrado en M-9 y/o M-7 con consistencia ≥70% de instancias.
- **H0**: el secuenciador neutro no es significativamente peor que la optimización del recorrido en este dominio.

## 3. Objetivo

1. Reutilizar el harness de SPEC-010 (runner, evaluador, benchmark congelado, reporte) para comparar **heurísticas de ordenamiento intra-ruta** (p. ej. 2-opt, 2-opt*, Or-opt, óptimo de inserción, o un TSP exacto para rutas pequeñas) contra el secuenciador neutro, sobre la asignación de la estrategia seleccionada.
2. Producir evidencia formal (hallazgos H021+, decisiones, artefactos) para elegir el método de ordenamiento e integrarlo al pipeline de medición.
3. Medir el efecto del ordenamiento sobre las métricas operacionales (M-7, M-8, M-9) y cerrar el trade-off detectado en H020.

## 4. Alcance

- Reutilización completa del harness experimental de SPEC-010 (sin reimplementación).
- Comparación de **métodos de ordenamiento intra-ruta** sobre la asignación congelada de la estrategia seleccionada, en las 10 instancias de comparación.
- El ordenamiento optimizado reemplaza al secuenciador neutro en el evaluador (variante experimental del secuenciador, mismo contrato).
- La integración productiva (UI de secuencia, SPEC-009 ya visualiza secuencia) queda como decisión de negocio posterior.

## 5. Excluido

- Cambios a la asignación (la estrategia de asignación queda fijada por SPEC-010).
- Nuevas estrategias de asignación.
- Benchmarks nuevos o modificación del congelado (D016, D024).
- La integración productiva del método de ordenamiento (ver Regla de Evolución, §9).

## 5.1 Amenaza a la validez interna (heredada de KD-002)

El experimento utiliza únicamente la asignación generada por B3-NearestNeighbor. Las conclusiones sobre el efecto del ordenamiento **solo son válidas para esa asignación**: no permiten afirmar que el mismo método produciría el mismo efecto sobre KMeans, Sweep, Clarke-Wright, etc. Esta limitación es exactamente el acoplamiento estrategia–secuenciador registrado como **KD-002**; SPEC-011 lo reduce pero no lo elimina.

## 5.2 Regla de evolución

Si SPEC-011 demuestra mejoras relevantes del ordenamiento sobre el secuenciador neutro, el siguiente paso **no será integrar inmediatamente el método a producción**, sino decidir si es necesario ejecutar un experimento factorial asignación × secuenciador para aislar ambos efectos (KD-002, etapa 2). Solo tras esa evidencia se evalúa la integración productiva.

## 6. Métricas

Reutiliza M-7, M-8, M-9 (operacionales), M-10 (compacidad, D022a) y M-11 (tiempo de cómputo del ordenador). El criterio de selección pre-registrado se redefine para el nuevo problema (mejora sobre el secuenciador neutro).

**Baseline de comparación**: el secuenciador neutro de SPEC-010 pasa a denominarse formalmente **BL-S (Baseline Sequencer)**, consistente con la nomenclatura de SPEC-010 (BL-T, BL-C).

## 7. Criterios de aceptación (borrador)

- **CA-1**: el método de ordenamiento se registra como plugin del secuenciador (mismo contrato) sin tocar runner/evaluador.
- **CA-2**: el benchmark congelado no se modifica (baseline:verify idéntico).
- **CA-3**: todos los métodos se ejecutan sobre las 10 instancias de comparación y producen reporte.
- **CA-4**: determinismo: corridas repetidas → resultados idénticos.
- **CA-5**: el reporte compara cada método contra el baseline BL-S con anclas y aplica el criterio mecánicamente.
- **CA-6**: el reporte de cierre registra el estado de cada KD (KD-001–KD-004): **comprobado / refutado / no analizado + motivo** (ver §9).
- **CA-7**: los resultados del experimento son observables e inspeccionables por el investigador mediante la infraestructura de SPEC-012 (D028): reporte comparativo visible en el frontend (tabla de métodos, M-7/M-8/M-9, criterio pre-registrado, veredicto y JSON crudo). Sin esto H4 no se cierra.

## 8. Plan

- H0: estado heredado (SPEC-010) verificado y asignación de B3 persistida.
- H1: contrato de secuenciador optimizado + primeros métodos (2-opt, Or-opt).
- H2: comparación completa + reporte.
- H3: análisis y evidencia (hallazgos H021+, decisiones, evidence-matrix) — incluye evaluar el estado de los KD contra los resultados del experimento.
- H4: cierre — documento técnico (con sección de seguimiento de KD), integración de secuencia (SPEC-009), actualización de AGENTS.md, actualización del roadmap experimental y registro del estado de los KD abiertos. **La SPEC-011 no se cierra hasta que sus resultados sean observables mediante SPEC-012 (D028, CA-7, T030).**

## 9. Preguntas abiertas heredadas (seguimiento de Knowledge Debt)

Este experimento **reduce, pero no elimina**, las siguientes preguntas (detalle en `research/knowledge-debt.md`). El plan exige que al cierre de cada hito de análisis se registre, para cada KD, si la evidencia de este spec lo **comprobó**, lo **refutó**, o **no lo analizó** (indicando el motivo). Ese estado se consigna en el documento técnico de cierre y en `evidence-matrix.md`.

| KD | Pregunta | Relación con SPEC-011 | Estado esperado al cierre |
|----|----------|----------------------|---------------------------|
| KD-001 | ¿Puede eliminarse el trade-off M-7 ↔ M-8/M-9? | El ordenamiento optimizado ataca M-7 directamente | Comprobar / reducir parcialmente; verificar si degrada M-9/M-8 |
| KD-002 | ¿El ranking de asignaciones cambia al variar el secuenciador? | Este spec lo reduce (aísla el efecto del ordenamiento sobre B3) pero no lo elimina | Reducir; factorial (etapa 2) queda como SPEC posterior condicional |
| KD-003 | ¿Los resultados se mantienen con datos reales? | Fuera de alcance (benchmark sintético congelado) | No analizado — motivo: requiere validación externa (datos reales), no disponible en este spec |
| KD-004 | ¿Generaliza fuera de Valparaíso? | Fuera de alcance (dominio único D021) | No analizado — motivo: requiere otro grafo OSRM, fuera del alcance de este spec |

**Nota de trazabilidad**: si un KD no puede responderse en este spec, la pregunta se re-evalúa en la siguiente SPEC (patrón EDSE: cada SPEC responde una pregunta delimitada y reduce las incertidumbres heredadas).

## 10. Estado

CERRADA (2026-12-26). H0–H4 completados: H0 asignaciones B3 congeladas; H1 contrato `TourSequencer` + BL-S/2-opt/Or-opt; H2 30 corridas viales (criterio v2 congelado D029) → H0 documentada (ningún método supera el criterio; 2-opt/Or-opt M-9 −4.98% descriptivo, sin selección); H3 análisis, H021–H022, D030, KD-001/KD-002 Reduced; H4 documento técnico, checklist, verificación visual D028 (T030) y cierre. Ver `technical-report.md` y `h4-report.md`.
