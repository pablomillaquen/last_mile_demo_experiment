# Feature Specification (draft): Ordenamiento intra-ruta (VRP) sobre la estrategia seleccionada

**Feature Branch**: `011-route-ordering`

**Created**: 2026-08-02

**Status**: Draft (en planificación)

**Estado heredado**: SPEC-010 CERRADA (2026-08-02). HYP-010-01 refutada (H020): ninguna estrategia supera CA-12. B3-NearestNeighbor es el candidato natural por evidencia descriptiva (mejor M-9 = 568 km y M-8 = 0.925, mejor sensibilidad de presupuesto en el rango 360–720).

## 1. Contexto

SPEC-010 construyó el harness de asignación y probó la hipótesis HYP-010-01 sobre red vial. La conclusión fue que **ninguna estrategia de asignación supera el criterio pre-registrado** (CA-12) porque todas mejoran costo vial (M-9) y factibilidad (M-8) pero empeoran el balance de tiempo (M-7): el **secuenciador neutro** (nearest-neighbor fijo, S1) no optimiza el recorrido y su suboptimalidad se filtra a M-7.

SPEC-011 ataca la siguiente variable: el **orden intra-ruta**. La asignación (qué paquete va en qué ruta) ya está decidida por la estrategia seleccionada; el problema es **en qué orden se visitan** los paquetes de cada ruta para minimizar el costo operacional (recorrido y tiempo) — el recorrido optimizado era explícitamente el alcance diferido de SPEC-010 (spec.md §5, S1, Regla de Evolución).

## 2. Hipótesis

**HYP-011-01 (borrador)**: optimizar el orden intra-ruta de las asignaciones de B3-NearestNeighbor (o la estrategia seleccionada) reduce el costo vial del tour (M-9) y mejora el balance de tiempo (M-7) frente al secuenciador neutro de SPEC-010, sin degradar la factibilidad (M-8), en el benchmark congelado de Gran Valparaíso.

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

## 6. Métricas

Reutiliza M-7, M-8, M-9 (operacionales), M-10 (compacidad) y M-11 (tiempo de cómputo del ordenador). El criterio de selección pre-registrado se redefine para el nuevo problema (mejora sobre el secuenciador neutro).

## 7. Criterios de aceptación (borrador)

- **CA-1**: el método de ordenamiento se registra como plugin del secuenciador (mismo contrato) sin tocar runner/evaluador.
- **CA-2**: el benchmark congelado no se modifica (baseline:verify idéntico).
- **CA-3**: todos los métodos se ejecutan sobre las 10 instancias de comparación y producen reporte.
- **CA-4**: determinismo: corridas repetidas → resultados idénticos.
- **CA-5**: el reporte compara cada método contra el secuenciador neutro con anclas y aplica el criterio mecánicamente.

## 8. Plan

- H0: estado heredado (SPEC-010) verificado y asignación de B3 persistida.
- H1: contrato de secuenciador optimizado + primeros métodos (2-opt, Or-opt).
- H2: comparación completa + reporte.
- H3: análisis y evidencia (hallazgos H021+, decisiones, evidence-matrix).
- H4: cierre — documento técnico, integración de secuencia (SPEC-009) y actualización de AGENTS.md.

## 9. Estado

Draft inicial (2026-08-02). Pendiente de planificación detallada (plan.md) y checklist.
