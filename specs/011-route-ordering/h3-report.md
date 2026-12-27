# Informe H3 — SPEC-011: Análisis, veredicto y seguimiento de Knowledge Debt

**Fecha**: 2026-12-26
**Estado**: H3 COMPLETADO — análisis de evidencia H2 (sin iniciar H4)
**Base experimental**: H2 (`specs/011-route-ordering/h2-report.md`), reporte
`storage/app/experimental/reports/sequencing_vial_20261227_010133.json`
(SHA-256 `ae99b82dfde48846671cc9ce600a0a908b6a2033bc63aab911d938382afcaa5a`).

## 0. Verificaciones previas solicitadas (pre-H3)

### A. Precisión de los cálculos del criterio

- `SequencingReporter` evalúa umbral y consistencia sobre las **fracciones sin
  redondear** calculadas a partir de las métricas persistidas (definición de
  `AssignmentEvaluator`, SPEC-010; 4 decimales por instancia). El redondeo
  ocurre **solo** al construir campos de presentación del reporte
  (`improvement_percent`, `consistency_percent`, medias agregadas).
- Umbral: `improvement_fraction >= threshold_percent / 100` (sin usar el
  porcentaje redondeado). Consistencia: `instances_better / total >=
  consistency_percent / 100` (sin redondeo intermedio).
- Comprobación numérica (valores crudos sobre el reporte H2):

| Método | Métrica | Fracción cruda | % redondeado | Consistencia |
|---|---|---:|---:|---:|
| 2-opt | M-7 | 0.029319524469404296 | 2.93 | 7/10 = 0.70 |
| 2-opt | M-9 | 0.049765049938839276 | 4.98 | 10/10 = 1.00 |
| Or-opt | M-7 | 0.006527605572168382 | 0.65 | 4/10 = 0.40 |
| Or-opt | M-9 | 0.04983318302011029 | 4.98 | 10/10 = 1.00 |

- 2-opt en M-7 cumple **exactamente** 7/10 instancias: `7/10 >= 70/100` es
  verdadero sin ambigüedad. Aun así no califica porque su mejora media cruda
  (2.93%) < 10%.
- Tests añadidos en `SequencingReporterTest`:
  - `test_reporter_uses_unrounded_values_for_threshold_and_rounds_only_for_display`
    (caso 9.999% → se muestra 10.0% pero `threshold_met=false`),
  - `test_reporter_consistency_boundary_7_of_10_passes` (frontera exacta 7/10
    cumple consistencia).

### B. Definición de mejora relativa y direcciones vs SPEC-010

- `SequencingReporter::METRIC_DIRECTION` =
  `{M-7: lower, M-8: higher, M-9: lower}`, idéntico a
  `ComparisonReporter::METRIC_DIRECTION` (SPEC-010); verificado por test
  `test_reporter_directions_match_spec010`.
- Fórmula aplicada (congelada en `h2-criterion.md`):
  - menor-mejor (M-7, M-9): `I_m = (mean_BL-S − mean_C) / mean_BL-S`;
  - mayor-mejor (M-8): `I_m = (mean_C − mean_BL-S) / mean_BL-S`.
- Consistencia: comparación estricta por instancia en el mismo sentido
  (M-7/M-9: candidato < BL-S; M-8: candidato > BL-S), igual que SPEC-010.
- No se modificó el criterio ni las definiciones de métricas.

### C. Compatibilidad visual con SPEC-012 (D028)

- Estado: **pendiente para H4 (T030)**. En H2 se verificó la API
  (`/api/experimental/reports` lista 13 reportes; detalle y `/raw` del reporte
  nuevo → 200; reportes SPEC-010 intactos). Una respuesta HTTP 200 no demuestra
  que la tabla, métricas, criterio y diagnósticos se muestren correctamente en
  el frontend. No se declara verificada la observabilidad visual hasta H4.

## 1. Aplicación del criterio y veredicto (T017)

Criterio v2 congelado aplicado mecánicamente en `SequencingReporter` (H2):

- 2-opt: M-9 +4.98% (cons. 10/10), M-7 +2.93% (cons. 7/10), guard M-8 OK
  (media 0.925 ≥ 0.925; 10/10 no peores) → **ninguna métrica califica** (ambas
  < 10%) → `passes = false`.
- Or-opt: M-9 +4.98% (cons. 10/10), M-7 +0.65% (cons. 4/10), guard M-8 OK
  (10/10 no peores) → **ninguna métrica califica** → `passes = false`.
- `selection_summary`: `passing_methods = []`, `selected_method = null`,
  `verdict = "h0_documented"`.

**Conclusión**: HYP-011-01 **no se confirma** bajo el criterio pre-registrado.
Se documenta **H0** (el secuenciador neutro BL-S no es demostrablemente peor que
la optimización intra-ruta en este dominio bajo el umbral y consistencia
exigidos). No se selecciona ningún secuenciador ni se declara ganador; las
mejoras descriptivas en M-9 (~5%) no constituyen selección formal.

## 2. Efecto sobre M-7 y M-8 (T018) — evidencia para KD-001

- **M-9**: ambos métodos reducen la distancia total ~4.98% y mejoran en 10/10
  instancias; el efecto es consistente pero queda por debajo del umbral 10%.
- **M-7**: mejora descriptiva pequeña: 2-opt +2.93% (7/10 instancias, justo el
  mínimo de consistencia), Or-opt +0.65% (4/10). Ninguno alcanza 10%. El
  ordenamiento no elimina el desbalance temporal; el trade-off M-7 ↔ M-8/M-9 no
  se resuelve.
- **M-8**: sin degradación: media 0.925 igual a BL-S y 10/10 instancias no
  peores para ambos métodos (no hubo instancia peor). El guard se cumple.
- **Comparación 2-opt vs Or-opt (descriptiva, no selección)**: M-9 agregado casi
  idéntico (4.98% ambos); 2-opt tiene mejor comportamiento en M-7 (+2.93% vs
  +0.65%, consistencia 7/10 vs 4/10), menor costo de cómputo (M-11 medio
  0.0146 s vs 0.0468 s; BL-S 0.0024 s) y convergencia completa 40/40 rutas,
  frente a Or-opt 26/40 convergidas (12 `max_passes`, 2 `max_evaluations`).
  Ninguna de estas diferencias constituye selección formal según el criterio.

## 3. Evaluación de Knowledge Debt (T019)

| KD | Estado previo | Estado H3 | Evidencia H2/H3 | Próxima evidencia esperada |
|---|---|---|---|---|
| **KD-001** (trade-off estructural M-7 ↔ M-8/M-9) | Open | **Reduced** | H021: ordenamiento reduce M-9 ~4.98% (10/10) sin degradar M-8; pero M-7 solo +2.93%/+0.65% (<10%) → no elimina el trade-off ni califica | Función objetivo multi-criterio / restricción explícita de balance (SPEC posterior) |
| **KD-002** (acoplamiento estrategia–secuenciador) | Open | **Reduced** | H021/H022: se aisló el efecto del secuenciador sobre B3 fija (2-opt/Or-opt, 10 instancias); no se evaluó el ranking de asignaciones ni la interacción A×B | Experimento factorial asignación × secuenciador (condicional; **no se ejecuta automáticamente**) |
| **KD-003** (validación con benchmark real) | Open | **Open** (no analizado) | Sin evidencia nueva; benchmark sintético congelado | Datos reales de operación (S4 / BL-O) |
| **KD-004** (dominio Valparaíso / ¿generaliza?) | Open | **Open** (no analizado) | Sin evidencia nueva; dominio único | Segundo dominio / otro grafo OSRM |

**Sobre KD-002 (evaluación de H3)**: el factorial asignación × secuenciador
resolvería si el ranking de estrategias de asignación cambia al variar el
secuenciador (efecto A, B e interacción A×B). La evidencia de SPEC-011 es un
efecto modesto y consistente de M-9 (~5%) sobre una sola asignación (B3), sin
criterio cumplido; **no justifica por sí sola ejecutar el factorial ahora**.
Se mantiene como etapa condicional: solo tendría sentido si se decide perseguir
la interacción o generalizar el efecto del ordenamiento a otras asignaciones.

## 4. Gestión de conocimiento derivada (T020–T023)

- **H021** y **H022** registrados en `research/hallazgos.md`.
- **D030** registrada en `research/decisiones.md`: resultado H3 (H0 documentada,
  sin selección; no integración productiva; KD-001/KD-002 Reduced; factorial
  condicional no automático).
- `research/evidence-matrix.md` actualizado (trazabilidad PI-019/SPEC-011,
  hallazgos H021–H022, D030, estado de KD).
- **M-11 (viabilidad operacional, T023)**: registrado en H2 y consolidado:
  media BL-S 0.0024 s, 2-opt 0.0146 s (~6.1× BL-S), Or-opt 0.0468 s (~19.5×
  BL-S; ~3.2× 2-opt) por instancia; tiempo total de corrida H2 1.2936 s.
  Con los presupuestos congelados, Or-opt no converge en 14/40 rutas y su costo
  es mayor sin ventaja agregada en M-9 frente a 2-opt.
- `specs/011-route-ordering/tasks.md`: T017–T023 marcadas `[x]`.

## 5. Desviaciones

- Sin desviaciones del plan H3 ni cambios de criterio/parámetros tras H2.
- C (verificación visual frontend) permanece pendiente H4/T030 por D028.
- Suite tras prechecks H3: **24 tests passed / 466 assertions**
  (`SequencingReporterTest`: 8 tests / 31 assertions).

**Siguiente paso**: H4 (documento técnico con sección de KD, checklist final,
verificación visual D028 T030, cierre) — pendiente de autorización.
