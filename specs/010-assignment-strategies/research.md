# Research — SPEC-010: Evaluación experimental de estrategias de asignación automática

## Estado: Cerrada (2026-08-02)

## 1. Fundamento experimental (HYP-010-01)

Las estrategias de **construcción de rutas** (familia B) que consideran simultáneamente la
asignación y la estructura de la red vial producirán soluciones **más balanceadas** y de
**menor costo operacional** que las estrategias de **particionado geográfico** (familia A).

**Racional**:
- El particionado geográfico (K-Means, DBSCAN) asigna por cercanía espacial y luego resuelve
  la vialidad; no considera capacidad de tiempo ni topología vial al asignar.
- La construcción de rutas (Sweep, Clarke-Wright, Nearest Neighbor) incorpora el costo de
  recorrido durante la asignación, alineándose mejor con la métrica operacional real.

**Alternativas consideradas**:
- *Comparar solo dentro de una familia*: no responde la pregunta de negocio (qué tipo de
  estrategia adoptar).
- *Comparar contra un solo baseline (seeder)*: confunde control técnico con objetivo de negocio.
  Se adoptaron tres baselines semánticos (D020).

**Métricas de prueba** (spec.md §9): balance en tiempo (M-7), factibilidad (M-8), costo vial del
tour resultante (M-9) — todas sobre red vial real.

## 2. Decisiones heredadas aplicadas

- **D016** (multi-instancia): benchmark ≥10 instancias; prohíbe n=1.
- **D018** (comparación justa): mismo secuenciador neutro, misma base vial, mismos parámetros.
- **D020** (tres baselines): operacional / técnico / control.
- **D021** (dominio Valparaíso): continuidad experimental con SPEC-001–009.

## 3. Hallazgos relevantes

- H001/H005/H006 + PI-005: la asignación nunca fue automatizada; esta spec la ataca.
- H007–H009/H012: geodésica inválida cruzando la bahía → medición vial obligatoria.
- H010/PI-012: modo vial ~330× más lento → batch + caché.
- H011/PI-015: escalabilidad hasta 500 paquetes.

## 4. Pregunta de investigación

- **PI-019** (abierta, cierra en esta spec): ¿qué estrategia produce la mejor distribución de
  paquetes entre vehículos sobre red vial en Gran Valparaíso?

## 5. Nota de diseño (decisión pendiente de tareas)

- Proveedor de distancias: vial batch (default) vs geodésica con penalización TDI (fallback) —
  decisión experimental a registrar en H3 (T017).
- Presupuesto diario de tiempo: configurable, factibilidad por rango (S3).
- **Set de estrategias (2026-08-01, pre-freeze)**: se reduce la primera comparación a
  A1–A2 (K-Means, Balanced K-Means) + B1–B3 (Sweep, Clarke-Wright, Nearest Neighbor).
  DBSCAN/HDBSCAN se excluyen por razón metodológica (K≠flota fuerza heurísticas de post-proceso;
  densidad ya controlada en instancias sintéticas → evidencia circular; spec.md §5) y quedan
  como extensión registrable (SPEC-010B).
- **Benchmark congelado (2026-08-01)**: 10 instancias de comparación (2 concentradas 150,
  2 concentradas 300, 2 mixtas 300, 2 dispersas 500, 2 muy dispersas 500) + 3 de calibración
  excluidas (1 concentrada 200, 1 mixta 350, 1 dispersa 500); flota = 4, capacidad = paquetes
  (límite `ceil(N/4)`).
- **Calibración común** (H4): parámetros por defecto + 3 instancias de calibración excluidas +
  congelamiento pre-registrado (CA-11).
- **Criterio de selección pre-registrado** (H4): mejora media sobre el mejor baseline ≥ umbral
  práctico + consistencia en ≥70% de instancias, aplicado mecánicamente a **nivel estrategia** (CA-12).

## 6. Revisión del asistente (2026-08-01)

Comentarios del asistente externo aplicados antes de congelar el draft:
- Reducción del set de estrategias (7 → 5 + 2 baselines).
- Justificación explícita del secuenciador neutro (no aproxima TSP óptimo; S1).
- Sección de Calibración de Parámetros (protocolo común pre-registrado).
- Criterio de Selección pre-registrado (umbral práctico + consistencia).
- Lenguaje corregido: se selecciona "la estrategia (o familia)", no "la familia ganadora".

Refinamientos metodológicos finales (segunda ronda del asistente, aplicados):
- **Benchmark congelado** en spec.md §4 (composición 10+3 explícita).
- **Diseño experimental** explícito: variable independiente (estrategia), dependientes (M-7 a M-10),
  controladas (depósito, benchmark, matriz vial, secuenciador, flota, capacidad, calibración).
- **Variantes de algoritmo definidas**: A1 k-means++/100 iteraciones; A2 + rebalanceo por capacidad;
  B1 Sweep corte por capacidad; B2 Clarke-Wright **paralelo** con ahorros viales; B3 renombrado a
  **Nearest Neighbor**.
- **Capacidad = número de paquetes**, flota = 4 (explícito).
- **Amenazas a la validez** declaradas (interna/externa/constructo/conclusión).
- Nivel de la hipótesis (familia) vs nivel de la decisión (estrategia) explicitado.

Evaluación del asistente: alineación 10/10, continuidad 10/10, metodología 10/10, claridad 9.5/10,
arquitectura 9.5/10, alcance 7.5/10 → con los refinamientos finales, la valoración sube a ~9.7/10
y el alcance queda acotado.
