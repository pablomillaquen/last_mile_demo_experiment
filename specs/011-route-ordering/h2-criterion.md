# Criterio de comparación pre-registrado y congelado para H2 — SPEC-011

**Estado**: **CONGELADO** el 2026-12-26, antes de ejecutar cualquier corrida de
H2. Cualquier cambio posterior a la primera corrida comparativa invalida el
pre-registro. Cualquier ajuste previo a la corrida debe justificarse sin observar
resultados comparativos y documentarse como nueva versión.

**Configuración**: `backend/config/experimental.php` →
`experimental.sequencer_selection`.

## 1. Unidad experimental y referencias

- **Benchmark**: congelado, 10 instancias de comparación (seeds 101–110), modo
  **vial**, matriz vial única (misma para todos los métodos).
- **Asignación**: B3-NearestNeighbor congelada en H0
  (`backend/artifacts/assignments/b3_nearest_neighbor_vial.json`,
  SHA-256 `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`).
  La asignación de paquetes a vehículos no cambia; la única variable independiente
  es el secuenciador intra-ruta.
- **Baseline**: **BL-S** (secuenciador neutro).
- **Candidatos**: **2-opt** y **Or-opt** (evaluados por separado contra BL-S).
- **Condiciones idénticas**: mismo benchmark, misma asignación, misma matriz vial
  y mismos parámetros de secuenciador para todos los métodos; parámetros de
  búsqueda actuales congelados (sin aumentar presupuesto):
  - 2-opt: `seed=0`, `max_passes=25`, `max_evaluations=250000`.
  - Or-opt: `seed=0`, `segment_lengths=[1,2,3]`, `max_passes=25`,
    `max_evaluations=250000`.

### Definiciones de métricas (heredadas de SPEC-010, no se redefinen)

- **M-7** (balance en tiempo): coeficiente de variación de la duración estimada
  por ruta; **menor es mejor**.
- **M-8** (factibilidad): proporción de rutas cuyo tiempo estimado ≤ presupuesto
  diario (`budgetMin` del evaluador); **mayor es mejor**.
- **M-9** (costo vial): suma de distancias del tour resultante; **menor es mejor**.
- **M-11** (tiempo de cómputo): informativa de viabilidad; **no** es métrica de
  selección.
- Definiciones operativas: `AssignmentEvaluator` de SPEC-010 (sin cambios en
  H1/H2); direcciones idénticas a `ComparisonReporter::METRIC_DIRECTION`.

## 2. Roles de las métricas

- **M-9**: métrica primaria de selección (costo vial total).
- **M-7**: métrica secundaria de selección (balance de tiempo).
- **M-8**: **guard** de no degradación de factibilidad (no es métrica de selección).
- **M-11**: informativa (solo se reporta para viabilidad operacional).

**Sin conjunto `claimed` mutable**: M-9 y M-7 se evalúan **siempre** para cada
método candidato con las mismas reglas. No se elige post-hoc qué métrica reclamar.

## 3. Definiciones de cálculo

Para un método candidato `C` y una métrica `m`:

- `mean_m(X)` = media aritmética de `m` en las 10 instancias para el método `X`.
- **Mejora relativa media** de `C` sobre `BL-S`:
  - métricas menores-mejor (M-7, M-9): `I_m(C) = (mean_m(BL-S) − mean_m(C)) / mean_m(BL-S)`
  - métricas mayores-mejor (M-8): `I_m(C) = (mean_m(C) − mean_m(BL-S)) / mean_m(BL-S)`
  - Si `mean_m(BL-S) == 0`, la métrica se reporta como no evaluable (en modo vial
    las tres operacionales tienen media > 0).
- **Consistencia** de `C` en `m`: proporción de instancias (sobre 10) en las que
  `C` es estrictamente mejor que BL-S en `m` (comparación estricta, sin tolerancia,
  igual que SPEC-010).
- **Métrica calificada**: `m ∈ {M-9, M-7}` califica para `C` si y solo si:
  `I_m(C) ≥ threshold_percent` **y** `consistency_m(C) ≥ consistency_percent`.

## 4. Regla de veredicto por método (mecánica)

Parámetros congelados: `threshold_percent = 10` (10%),
`consistency_percent = 70` (≥ 7 de 10 instancias),
`required_qualifying_metrics = 1` sobre `improvement_metrics = [M-9, M-7]`,
`guard_metrics = [M-8]`.

Un candidato `C` **pasa** si y solo si se cumplen:

1. **Mejora calificada**: al menos una métrica de `{M-9, M-7}` cumple
   simultáneamente `I_m(C) ≥ 10%` y `consistency_m(C) ≥ 70%`.
   (Ambas métricas se evalúan siempre; no hay selección post-hoc de métricas.)
2. **Guard M-8**: `mean_M8(C) ≥ mean_M8(BL-S)` (`I_M8(C) ≥ 0`); no se exige
   mejora en M-8, solo no degradar su media.

`passes(C) = condición 1 AND condición 2`.

**Veredicto**:

- Ningún método pasa → se documenta **H0** de HYP-011-01; se registran estados de
  KD-001–004 en H3/H4; no se reinterpreta post-hoc.
- Un método pasa → es el método seleccionado por el criterio.
- Ambos métodos pasan → **desempate pre-registrado**: mayor `I_M9(C)` (comparada
  redondeada a 2 decimales porcentuales); si empatan, mayor `I_M7(C)`; si persiste
  el empate, no se fuerza ganador: ambos se registran y H3 documenta.
  M-11 no se usa para desempatar.

El veredicto se calcula **por método** y se aplica mecánicamente en H3 (T017).

## 5. Diagnóstico de búsqueda en la evidencia (obligatorio)

Los secuenciadores 2-opt y Or-opt exponen por ruta:

```json
"search": {"termination": "converged|max_passes|max_evaluaciones", "passes": 12, "evaluations": 250000}
```

(Estados permitidos: `converged`, `max_passes`, `max_evaluations`.)

El reporte y los artefactos de H2 deben incluir el diagnóstico de búsqueda por
método (por ruta o agregado con conteos por `termination`, y rangos/medias de
`passes` y `evaluations`), junto con la metadata del secuenciador. Los resultados
con `termination != converged` no deben presentarse como óptimos locales
convergidos. El JSON crudo debe conservar el diagnóstico para inspección (D028,
SPEC-012).

## 6. Obligaciones de reporte y observabilidad

- Reporte comparable por método: `I_M7`, `I_M8`, `I_M9`, consistencias M-7/M-8/M-9,
  métricas calificadas, guard M-8, `passes`, y veredicto mecánico.
- Trazabilidad: referencia/hash de la asignación B3 congelada, benchmark congelado,
  `sequencer` (nombre/método/parámetros) y diagnóstico de búsqueda (D024).
- Compatibilidad con la infraestructura de observabilidad de SPEC-012 (T029, D028)
  y verificación visual en el frontend (T030, H4). El diagnóstico de terminación
  debe formar parte de los artefactos de evidencia consumibles por
  `/api/experimental/reports`.
- Prohibido re-ajustar umbral, consistencia, guard, parámetros o presupuestos tras
  observar la corrida.

## 7. Resumen tabular (config `experimental.sequencer_selection`)

| Parámetro | Valor |
|---|---|
| baseline | `BL-S` |
| threshold_percent | `10` |
| consistency_percent | `70` |
| improvement_metrics | `['M-9', 'M-7']` (ambas siempre evaluadas) |
| required_qualifying_metrics | `1` |
| guard_metrics | `['M-8']` (media ≥ BL-S) |
| informational_metrics | `['M-11']` |
| tie_break | `['M-9', 'M-7']` |
| instancias | `10` (seeds 101–110), modo `vial` |
| congelado | `2026-12-26` |
