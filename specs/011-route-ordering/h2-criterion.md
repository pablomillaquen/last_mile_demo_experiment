# Criterio de comparación pre-registrado para H2 — SPEC-011

**Estado**: **PROPUESTA PRE-REGISTRADA** documentada antes de ejecutar H2
(2026-12-20). Pendiente de confirmación del revisor; una vez confirmada y antes
de la primera corrida comparativa queda congelada. Prohibido re-ajustarla tras
ver los resultados (patrón CA-11/CA-12 de SPEC-010).

**Configuración**: `backend/config/experimental.php` →
`experimental.sequencer_selection`.

## 1. Unidad experimental y referencias

- **Benchmark**: congelado, 10 instancias de comparación (seeds 101–110), modo
  **vial**, matriz vial única (misma para todos los métodos).
- **Asignación**: B3-NearestNeighbor congelada en H0
  (`backend/artifacts/assignments/b3_nearest_neighbor_vial.json`,
  SHA-256 `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`).
  La asignación de paquetes a vehículos no cambia; solo cambia el secuenciador.
- **Baseline**: **BL-S** (secuenciador neutro).
- **Candidatos**: **2-opt** y **Or-opt** (evaluados por separado contra BL-S; no
  se compara 2-opt contra Or-opt en el criterio).
- **Métricas operacionales y direcciones**:
  - **M-7** (balance de tiempo, CV de duraciones): menor es mejor.
  - **M-8** (factibilidad, fracción de rutas ≤ presupuesto): mayor es mejor.
  - **M-9** (costo vial total del tour): menor es mejor.
- **M-11** (tiempo de cómputo) se reporta como costo operacional pero **no** forma
  parte del criterio de selección.

## 2. Definiciones (aplicación mecánica)

Para un método candidato `C` y una métrica `m`:

- `mean_m(X)` = media aritmética de `m` en las 10 instancias para el método `X`.
- **Mejora relativa media** de `C` sobre `BL-S`:
  - métricas menores-mejor (M-7, M-9): `I_m(C) = (mean_m(BL-S) − mean_m(C)) / mean_m(BL-S)`
  - métricas mayores-mejor (M-8): `I_m(C) = (mean_m(C) − mean_m(BL-S)) / mean_m(BL-S)`
  - Si `mean_m(BL-S) == 0`, la métrica se reporta como no evaluable y no puntúa.
- **Consistencia** de `C` en `m`: proporción de instancias (sobre 10) en las que
  `C` es estrictamente mejor que BL-S en `m` (mismo sentido y comparación estricta
  que SPEC-010; sin tolerancia).
- **Umbral práctico**: `threshold_percent = 10` → `I_m(C) ≥ 0.10`.
- **Consistencia mínima**: `consistency_percent = 70` → ≥ 70% (≥ 7 de 10
  instancias).

## 3. Regla de veredicto por método

Un candidato `C` **pasa** si y solo si se cumplen las tres condiciones:

1. **Mejora primaria**: al menos **una** de `{M-9, M-7}` cumple
   `I_m(C) ≥ 10%`. Sea `claimed(C)` el conjunto de métricas primarias que cumplen
   el umbral (`required_primary_metrics = 1` sobre `primary_metrics = [M-9, M-7]`).
2. **Consistencia**: para **toda** métrica en `claimed(C)`,
   `consistency_m(C) ≥ 70%` (consistencia exigida solo sobre las métricas donde se
   reclama la ventaja, como en SPEC-010).
3. **No degradación de factibilidad**: `mean_M8(C) ≥ mean_M8(BL-S)`
   (`I_M8(C) ≥ 0`); no se exige mejora en M-8.

**Veredicto**:

- Ningún método pasa → se documenta **H0** de HYP-011-01 (no hay evidencia de
  mejora bajo el criterio pre-registrado); se registran los estados de KD-001–004
  en H3/H4; no se reinterpreta post-hoc.
- Un método pasa → es el método seleccionado por el criterio.
- Más de un método pasa → **desempate pre-registrado**: mayor `I_M9(C)`; si la
  diferencia es < 0.01 puntos porcentuales, mayor `I_M7(C)`; si persiste empate,
  ambos quedan registrados como empatados y H3 documenta sin forzar un ganador.
  M-11 no se usa para desempatar el criterio (solo viabilidad operacional).

El veredicto se calcula **por método** (no por familia) y se aplica mecánicamente
en H3 (T017). El reporte H2/H3 debe mostrar por método: `I_M7`, `I_M8`, `I_M9`,
consistencias M-7/M-8/M-9, `claimed`, guard M-8 y `passes`, además de la terminación
de búsqueda por ruta/lote (ver `h1-review.md` §5).

## 4. Condiciones de ejecución que deben quedar registradas (H2)

- Mismo benchmark congelado, misma asignación B3 congelada, misma matriz vial,
  mismos parámetros de secuenciador para todos los métodos
  (`config('experimental.sequencers.*.params')`).
- Registro de `sequencer` (nombre/método/parámetros) y referencia/hash de la
  asignación congelada y de los artefactos de evidencia (trazabilidad D024).
- El reporte debe ser compatible con la infraestructura de observabilidad de
  SPEC-012 (T029, D028) y sus resultados verificables visualmente (T030, H4).
- Sin re-ajuste de umbral, consistencia, guard ni parámetros tras observar la
  corrida.

## 5. Resumen tabular (para la implementación en H2/H3)

| Parámetro | Valor |
|---|---|
| baseline | `BL-S` |
| threshold_percent | `10` |
| primary_metrics | `M-9`, `M-7` |
| required_primary_metrics | `1` |
| consistency_percent | `70` |
| non_degradation_metrics | `M-8` (media ≥ BL-S) |
| tie_break | `M-9`, `M-7` |
| instancias | `10` (seeds 101–110), modo `vial` |
